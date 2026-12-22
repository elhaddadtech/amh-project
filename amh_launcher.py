# -*- coding: utf-8 -*-
"""
AMH - Centre de demarrage (Python + Tkinter).

Meme logique que demarrer-amh.bat :
  - MySQL : demarre directement mysqld.exe (sans Laragon) si le port 3306 est libre.
  - API   : php artisan serve:lan --port=8000 (fenetre "AMH - API port 8000").
  - Queue + scheduler : queue:listen + schedule:work.
  - Application bureau Tauri + web : npm run tauri dev (Vite 5173), puis navigateur.

Usage :
  python amh_launcher.py            -> interface graphique
  python amh_launcher.py --check    -> affiche l'etat des services puis quitte
"""

import json
import os
import queue
import socket
import subprocess
import sys
import threading
import time
import tkinter as tk
from tkinter import colorchooser, ttk
import urllib.error
import urllib.request
import webbrowser

APP_TITLE = "AMH - Centre de demarrage"
API_PORT = 8000
FRONT_PORT = 5173
DB_PORT = 3306
IS_WINDOWS = os.name == "nt"

CREATE_NEW_CONSOLE = getattr(subprocess, "CREATE_NEW_CONSOLE", 0)

# ---------------------------------------------------------------- Dossiers / config


def project_root():
    if getattr(sys, "frozen", False):
        base = os.path.dirname(os.path.abspath(sys.executable))
        if os.path.isdir(os.path.join(base, "backend")):
            return base
        parent = os.path.dirname(base)
        if os.path.isdir(os.path.join(parent, "backend")):
            return parent
        return base
    return os.path.dirname(os.path.abspath(__file__))


def config_path():
    base = os.getenv("APPDATA") or os.path.expanduser("~")
    folder = os.path.join(base, "AMH-Launcher")
    os.makedirs(folder, exist_ok=True)
    return os.path.join(folder, "config.json")


def load_config():
    try:
        with open(config_path(), "r", encoding="utf-8") as f:
            data = json.load(f)
            return data if isinstance(data, dict) else {}
    except Exception:
        return {}


def save_config(data):
    try:
        with open(config_path(), "w", encoding="utf-8") as f:
            json.dump(data, f, ensure_ascii=False, indent=2)
    except Exception:
        pass


# ---------------------------------------------------------------- Detection systeme


def get_local_ip():
    try:
        s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
        try:
            s.connect(("8.8.8.8", 80))
            ip = s.getsockname()[0]
            if ip and not ip.startswith("127."):
                return ip
        finally:
            s.close()
    except Exception:
        pass
    try:
        for info in socket.getaddrinfo(socket.gethostname(), None, socket.AF_INET):
            ip = info[4][0]
            if ip and not ip.startswith("127.") and not ip.startswith("169.254."):
                return ip
    except Exception:
        pass
    return "127.0.0.1"


def find_mysqld():
    root = os.getenv("LARAGON_ROOT") or r"C:\laragon"
    base = os.path.join(root, "bin", "mysql")
    try:
        for name in sorted(os.listdir(base), reverse=True):
            exe = os.path.join(base, name, "bin", "mysqld.exe")
            ini = os.path.join(base, name, "my.ini")
            if os.path.isfile(exe):
                return exe, ini
    except Exception:
        pass
    return None, None


def netstat_listeners():
    """Retourne {port: [(pid, adresse), ...]} pour les ports en ecoute."""
    result = {}
    try:
        out = subprocess.run(
            ["netstat", "-ano", "-p", "tcp"],
            capture_output=True, text=True, errors="ignore",
            creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0),
        ).stdout
    except Exception:
        return result
    for line in out.splitlines():
        parts = line.split()
        if len(parts) >= 5 and parts[0].upper() == "TCP" and parts[3].upper() == "LISTENING":
            host, _, port = parts[1].rpartition(":")
            if port.isdigit():
                try:
                    result.setdefault(int(port), []).append((int(parts[4]), host))
                except ValueError:
                    pass
    return result


def proc_name(pid):
    try:
        out = subprocess.run(
            ["tasklist", "/FI", f"PID eq {pid}", "/NH", "/FO", "CSV"],
            capture_output=True, text=True, errors="ignore",
            creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0),
        ).stdout.strip()
        if out and out.startswith('"'):
            return out.split('"')[1]
    except Exception:
        pass
    return "inconnu"


def api_responds(ip):
    """L'API AMH repond 405 sur /api/login (methode GET interdite)."""
    opener = urllib.request.build_opener(urllib.request.ProxyHandler({}))
    hosts = [(ip, 10), ("127.0.0.1", 3)] if ip else [("127.0.0.1", 3)]
    for host, timeout in hosts:
        url = f"http://{host}:{API_PORT}/api/login"
        try:
            with opener.open(url, timeout=timeout) as resp:
                return resp.status == 405
        except urllib.error.HTTPError as e:
            if e.code == 405:
                return True
        except Exception:
            continue
    return False


def workers_running():
    if not IS_WINDOWS:
        return False
    ps = ("if (Get-CimInstance Win32_Process | Where-Object { $_.Name -eq 'php.exe' "
          "-and $_.CommandLine -match 'queue:listen|schedule:work' }) { exit 0 } else { exit 1 }")
    try:
        return subprocess.run(
            ["powershell", "-NoProfile", "-Command", ps],
            capture_output=True,
            creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0),
            timeout=15,
        ).returncode == 0
    except Exception:
        return False


def system_is_dark():
    if not IS_WINDOWS:
        return False
    try:
        import winreg
        key = winreg.OpenKey(
            winreg.HKEY_CURRENT_USER,
            r"Software\Microsoft\Windows\CurrentVersion\Themes\Personalize",
        )
        value, _ = winreg.QueryValueEx(key, "AppsUseLightTheme")
        return value == 0
    except Exception:
        return False


class ServiceCheck:
    """Instantane de l'etat des 4 services."""

    def __init__(self):
        self.ip = get_local_ip()
        self.listeners = netstat_listeners()
        self.state = {}

        db = self.listeners.get(DB_PORT)
        self.state["mysql"] = ("on", f"Port {DB_PORT} actif") if db else ("off", f"Port {DB_PORT} libre")

        api = self.listeners.get(API_PORT)
        if not api:
            self.state["api"] = ("off", f"Port {API_PORT} libre")
        elif api_responds(self.ip):
            self.state["api"] = ("on", f"http://{self.ip}:{API_PORT}/api")
        else:
            pid, _ = api[0]
            self.state["api"] = ("conflict", f"Port {API_PORT} utilise par PID {pid} ({proc_name(pid)})")

        if workers_running():
            self.state["workers"] = ("on", "queue:listen + schedule:work")
        else:
            self.state["workers"] = ("off", "Non lances")

        front = self.listeners.get(FRONT_PORT)
        if not front:
            self.state["front"] = ("off", f"Port {FRONT_PORT} libre")
        else:
            pid, _ = front[0]
            name = proc_name(pid)
            if name.lower() == "node.exe":
                self.state["front"] = ("on", f"http://{self.ip}:{FRONT_PORT}")
            else:
                self.state["front"] = ("conflict", f"Port {FRONT_PORT} utilise par PID {pid} ({name})")

    def conflicts(self):
        return [k for k, (s, _) in self.state.items() if s == "conflict"]


# ---------------------------------------------------------------- Themes

THEMES = {
    "clair": {
        "bg": "#F3F5F9", "surface": "#FFFFFF", "surface_alt": "#E8ECF3",
        "border": "#D5DCE8", "text": "#172033", "muted": "#667188",
        "accent": "#2563EB", "success": "#16A34A", "danger": "#DC2626",
        "warn": "#D97706", "log_bg": "#F8FAFC", "log_text": "#1E293B",
    },
    "sombre": {
        "bg": "#0F1420", "surface": "#18202F", "surface_alt": "#232D40",
        "border": "#2C3850", "text": "#E6ECF7", "muted": "#93A0B8",
        "accent": "#4F8DFF", "success": "#34D399", "danger": "#F87171",
        "warn": "#FBBF24", "log_bg": "#0B101A", "log_text": "#CBD5E1",
    },
    "ocean": {
        "bg": "#0B1D2A", "surface": "#102A3C", "surface_alt": "#173A52",
        "border": "#1F4A66", "text": "#E3F2FA", "muted": "#8FB3C9",
        "accent": "#22B8CF", "success": "#4ADE80", "danger": "#FB7185",
        "warn": "#FCD34D", "log_bg": "#081620", "log_text": "#C9E4F0",
    },
    "ambre": {
        "bg": "#1A1410", "surface": "#261C15", "surface_alt": "#35271D",
        "border": "#4A3728", "text": "#F7EDE2", "muted": "#C4A98F",
        "accent": "#F59E0B", "success": "#86EFAC", "danger": "#FCA5A5",
        "warn": "#FDBA74", "log_bg": "#130E0A", "log_text": "#EADBC8",
    },
}
THEME_LABELS = [
    ("auto", "Auto (systeme)"), ("clair", "Clair"), ("sombre", "Sombre"),
    ("ocean", "Ocean"), ("ambre", "Ambre"),
]


def hex_to_rgb(color):
    color = color.lstrip("#")
    if len(color) == 3:
        color = "".join(c * 2 for c in color)
    return tuple(int(color[i:i + 2], 16) for i in (0, 2, 4))


def rgb_to_hex(rgb):
    return "#%02x%02x%02x" % tuple(max(0, min(255, int(v))) for v in rgb)


def mix(c1, c2, ratio):
    a, b = hex_to_rgb(c1), hex_to_rgb(c2)
    return rgb_to_hex(tuple(a[i] * (1 - ratio) + b[i] * ratio for i in range(3)))


def readable_text(bg):
    r, g, b = hex_to_rgb(bg)
    lum = (0.299 * r + 0.587 * g + 0.114 * b) / 255
    return "#0B1220" if lum > 0.6 else "#FFFFFF"


# ---------------------------------------------------------------- Application


class AmhLauncher(tk.Tk):
    def __init__(self):
        super().__init__()
        self.root_dir = project_root()
        self.ip = get_local_ip()
        self.cfg = load_config()
        self.theme_key = self.cfg.get("theme", "auto")
        self.accent_override = self.cfg.get("accent")
        self.palette = {}
        self._painted = []
        self._buttons = []
        self.q = queue.Queue()
        self.busy = False
        self.state = {}
        self._status_lock = threading.Lock()
        self._refresh_stop = False

        self.title(APP_TITLE)
        self.sw = self.winfo_screenwidth()
        self.sh = self.winfo_screenheight()
        try:
            self.scale = max(1.0, self.winfo_fpixels("1i") / 96.0)
        except Exception:
            self.scale = 1.0
        self.win_w = int(max(860 * self.scale, min(960 * self.scale, self.sw - 30)))
        self.win_h = int(max(560 * self.scale, min(680 * self.scale, self.sh - 90)))
        self.geometry(f"{self.win_w}x{self.win_h}")
        self.minsize(int(820 * self.scale), int(540 * self.scale))
        self.configure(bg="#F3F5F9")
        self._center()
        self._set_icon()
        self._build_ui()
        self.apply_theme(save=False)
        self._poll_queue()
        self._start_status_thread()
        self.log("Bienvenue dans le centre de demarrage AMH.", "info")
        self.log("Cliquez sur « Tout demarrer » pour lancer MySQL, l'API, la file et l'application.", "dim")

    # ---------- fenetre
    def _set_icon(self):
        try:
            ico = os.path.join(self.root_dir, "amh.ico")
            if os.path.isfile(ico):
                self.iconbitmap(ico)
        except Exception:
            pass

    def _center(self):
        w, h = self.win_w, self.win_h
        x = max(0, (self.sw - w) // 2)
        y = max(0, (self.sh - h) // 2 - 10)
        self.geometry(f"{w}x{h}+{x}+{y}")

    # ---------- construction UI
    def _build_ui(self):
        self.grid_columnconfigure(0, weight=1)
        self.grid_rowconfigure(3, weight=1)

        # ---- entete
        header = tk.Frame(self, bd=0)
        header.grid(row=0, column=0, sticky="ew", padx=22, pady=(14, 6))
        header.grid_columnconfigure(0, weight=1)
        self._paint(header, "frame", "bg")

        self.title_lbl = tk.Label(header, text="AMH", font=("Segoe UI", 22, "bold"), anchor="w")
        self.title_lbl.grid(row=0, column=0, sticky="w")
        self._paint(self.title_lbl, "label", "accent")
        self.sub_lbl = tk.Label(header, text="Centre de demarrage  ·  MySQL  ·  API  ·  File d'attente  ·  Bureau + Web",
                                font=("Segoe UI", 10), anchor="w")
        self.sub_lbl.grid(row=1, column=0, sticky="w", pady=(0, 0))
        self._paint(self.sub_lbl, "label", "muted")

        right = tk.Frame(header, bd=0)
        right.grid(row=0, column=1, rowspan=2, sticky="e")
        self._paint(right, "frame", "bg")

        tk.Label(right, text="Theme", font=("Segoe UI", 9)).grid(row=0, column=0, padx=(0, 6), sticky="e")
        self._paint(right.winfo_children()[-1], "label", "muted")
        self._theme_labels = [lbl for _, lbl in THEME_LABELS]
        cur = dict(THEME_LABELS).get(self.theme_key, THEME_LABELS[0][1])
        self.theme_var = tk.StringVar(value=cur)
        self.theme_menu = tk.OptionMenu(right, self.theme_var, *self._theme_labels, command=self._on_theme_pick)
        self.theme_menu.configure(font=("Segoe UI", 9), bd=0, relief="flat", highlightthickness=0,
                                  padx=10, pady=4, cursor="hand2")
        self.theme_menu["menu"].configure(font=("Segoe UI", 9))
        self.theme_menu.grid(row=0, column=1, sticky="e", pady=(2, 2))

        self.color_btn = tk.Button(right, text="Couleur...", font=("Segoe UI", 9), bd=0, relief="flat",
                                   padx=12, pady=5, cursor="hand2", command=self._pick_accent)
        self.color_btn.grid(row=0, column=2, padx=(8, 0), pady=(2, 2))
        self._buttons.append((self.color_btn, "secondary"))
        self.reset_btn = tk.Button(right, text="Reset", font=("Segoe UI", 9), bd=0, relief="flat",
                                   padx=10, pady=5, cursor="hand2", command=self._reset_colors)
        self.reset_btn.grid(row=0, column=3, padx=(6, 0), pady=(2, 2))
        self._buttons.append((self.reset_btn, "secondary"))

        # ---- bandeau adresse
        info = tk.Frame(self, bd=0, highlightthickness=1)
        info.grid(row=1, column=0, sticky="ew", padx=22, pady=(4, 6))
        info.grid_columnconfigure(1, weight=1)
        self._paint(info, "frame", "surface", border=True)
        self.info_bar = info

        self.ip_caption = tk.Label(info, text="ADRESSE SERVEUR (LAN)", font=("Segoe UI", 8, "bold"), anchor="w")
        self.ip_caption.grid(row=0, column=0, sticky="w", padx=(16, 0), pady=(10, 0))
        self._paint(self.ip_caption, "label", "muted")
        self.ip_lbl = tk.Label(info, text=self.ip, font=("Consolas", 15, "bold"), anchor="w")
        self.ip_lbl.grid(row=1, column=0, sticky="w", padx=(16, 0), pady=(0, 8))
        self._paint(self.ip_lbl, "label", "text")

        self.urls_lbl = tk.Label(info, text="", font=("Segoe UI", 9), anchor="w", justify="left")
        self.urls_lbl.grid(row=0, column=1, rowspan=2, sticky="w", padx=(24, 8))
        self._paint(self.urls_lbl, "label", "muted")
        self._update_urls()

        self.open_top_btn = tk.Button(info, text="Ouvrir l'application", font=("Segoe UI", 10, "bold"),
                                      bd=0, relief="flat", padx=16, pady=8, cursor="hand2",
                                      command=self.open_browser)
        self.open_top_btn.grid(row=0, column=2, rowspan=2, padx=(8, 14))
        self._buttons.append((self.open_top_btn, "secondary"))

        # ---- cartes services
        cards = tk.Frame(self, bd=0)
        cards.grid(row=2, column=0, sticky="ew", padx=22)
        self._paint(cards, "frame", "bg")
        for c in range(2):
            cards.grid_columnconfigure(c, weight=1, uniform="cards")
        self.cards = {}
        specs = [
            ("mysql", "MySQL", f"Base de donnees · port {DB_PORT} · sans Laragon"),
            ("api", "API AMH", f"Laravel serve:lan · port {API_PORT}"),
            ("workers", "File d'attente", "queue:listen + schedule:work"),
            ("front", "Bureau Tauri + Web", f"Application bureau et interface web · port {FRONT_PORT}"),
        ]
        for i, (key, title, desc) in enumerate(specs):
            card = tk.Frame(cards, bd=0, highlightthickness=1)
            card.grid(row=i // 2, column=i % 2, sticky="nsew", padx=(0 if i % 2 == 0 else 5, 5 if i % 2 == 0 else 0),
                      pady=4)
            card.grid_columnconfigure(1, weight=1)
            self._paint(card, "frame", "surface", border=True)

            dot = tk.Canvas(card, width=14, height=14, highlightthickness=0, bd=0)
            dot.grid(row=0, column=0, sticky="w", padx=(14, 0), pady=(10, 0))
            dot_id = dot.create_oval(2, 2, 12, 12, outline="", fill="#999999")
            self._paint(dot, "canvas", "bg")
            self._painted[-1] = (dot, "canvas_dot", dot_id)

            name = tk.Label(card, text=title, font=("Segoe UI", 11, "bold"), anchor="w")
            name.grid(row=0, column=1, sticky="w", padx=(4, 0), pady=(8, 0))
            self._paint(name, "label", "text")

            status = tk.Label(card, text="Verification...", font=("Segoe UI", 9, "bold"), anchor="w")
            status.grid(row=0, column=2, sticky="e", padx=(0, 14), pady=(8, 0))
            self._paint(status, "label", "muted")

            d = tk.Label(card, text=desc, font=("Segoe UI", 9), anchor="w")
            d.grid(row=1, column=1, columnspan=3, sticky="w", padx=(6, 16), pady=(2, 0))
            self._paint(d, "label", "muted")

            detail = tk.Label(card, text="", font=("Consolas", 9), anchor="w")
            detail.grid(row=2, column=1, columnspan=3, sticky="w", padx=(6, 16), pady=(2, 0))
            self._paint(detail, "label", "text")

            btn_row = tk.Frame(card, bd=0)
            btn_row.grid(row=3, column=0, columnspan=4, sticky="e", padx=12, pady=(4, 9))
            self._paint(btn_row, "frame", "surface")
            start_btn = tk.Button(btn_row, text="Demarrer", font=("Segoe UI", 9, "bold"), bd=0, relief="flat",
                                  padx=14, pady=5, cursor="hand2", command=lambda k=key: self.start_one(k))
            start_btn.pack(side="right")
            self._buttons.append((start_btn, "secondary"))

            self.cards[key] = {"dot": dot, "dot_id": dot_id, "status": status, "detail": detail, "btn": start_btn}

        # ---- barre d'actions
        actions = tk.Frame(self, bd=0)
        actions.grid(row=3, column=0, sticky="nsew", padx=22, pady=(2, 12))
        actions.grid_columnconfigure(0, weight=1)
        actions.grid_rowconfigure(0, weight=1)
        self._paint(actions, "frame", "bg")

        self.log_frame = tk.Frame(actions, bd=0, highlightthickness=1)
        self.log_frame.grid(row=0, column=0, sticky="nsew")
        self.log_frame.grid_columnconfigure(0, weight=1)
        self.log_frame.grid_rowconfigure(1, weight=1)
        self._paint(self.log_frame, "frame", "surface", border=True)

        log_head = tk.Label(self.log_frame, text="JOURNAL", font=("Segoe UI", 8, "bold"), anchor="w")
        log_head.grid(row=0, column=0, sticky="w", padx=14, pady=(10, 4))
        self._paint(log_head, "label", "muted")

        self.log_text = tk.Text(self.log_frame, height=8, bd=0, relief="flat", wrap="word",
                                font=("Consolas", 9), padx=12, pady=8, state="disabled",
                                highlightthickness=0, cursor="arrow")
        self.log_text.grid(row=1, column=0, sticky="nsew", padx=(8, 0), pady=(0, 8))
        self.ttk_style = ttk.Style(self)
        self.ttk_style.theme_use("clam")
        sb = ttk.Scrollbar(self.log_frame, command=self.log_text.yview, style="AMH.Vertical.TScrollbar")
        sb.grid(row=1, column=1, sticky="ns", padx=(0, 6), pady=(0, 8))
        self.log_text.configure(yscrollcommand=sb.set)
        self._paint(self.log_text, "text", "log")
        self.scrollbar = sb
        for tag in ("ok", "err", "warn", "info", "dim"):
            self.log_text.tag_config(tag, font=("Consolas", 9, "bold" if tag in ("ok", "err") else "normal"))

        side = tk.Frame(actions, bd=0)
        side.grid(row=0, column=1, sticky="ns", padx=(12, 0))
        self._paint(side, "frame", "bg")

        self.start_all_btn = tk.Button(side, text="Tout demarrer", font=("Segoe UI", 12, "bold"), bd=0,
                                       relief="flat", padx=22, pady=12, cursor="hand2",
                                       command=self.start_all)
        self.start_all_btn.pack(fill="x", pady=(0, 8))
        self._buttons.append((self.start_all_btn, "primary"))

        self.check_btn = tk.Button(side, text="Verifier", font=("Segoe UI", 10, "bold"), bd=0, relief="flat",
                                   padx=18, pady=9, cursor="hand2", command=self.refresh_status)
        self.check_btn.pack(fill="x", pady=(0, 8))
        self._buttons.append((self.check_btn, "secondary"))

        self.open_btn = tk.Button(side, text="Ouvrir dans le navigateur", font=("Segoe UI", 10), bd=0,
                                  relief="flat", padx=18, pady=9, cursor="hand2", command=self.open_browser)
        self.open_btn.pack(fill="x", pady=(0, 8))
        self._buttons.append((self.open_btn, "secondary"))

        self.stop_btn = tk.Button(side, text="Arreter les services", font=("Segoe UI", 10), bd=0, relief="flat",
                                  padx=18, pady=9, cursor="hand2", command=self.stop_all)
        self.stop_btn.pack(fill="x", pady=(18, 8))
        self._buttons.append((self.stop_btn, "danger"))

        self.footer = tk.Label(side, text="Pret.", font=("Segoe UI", 9), anchor="w", justify="left", wraplength=210)
        self.footer.pack(fill="x", pady=(8, 0))
        self._paint(self.footer, "label", "muted")

    # ---------- peinture / themes
    def _paint(self, widget, kind, role, border=False):
        item = (widget, kind, role)
        if kind == "frame":
            item = (widget, kind, role, border)
        self._painted.append(item)

    def _c(self, role):
        return self.palette.get(role, "#888888")

    def _resolve_theme(self):
        key = self.theme_key
        if key == "auto":
            key = "sombre" if system_is_dark() else "clair"
        return dict(THEMES.get(key, THEMES["clair"]))

    def apply_theme(self, save=True):
        pal = self._resolve_theme()
        if self.accent_override:
            pal["accent"] = self.accent_override
        self.palette = pal
        self.configure(bg=pal["bg"])
        self.log_text.configure(bg=pal["log_bg"], fg=pal["log_text"], insertbackground=pal["log_text"])
        for tag, role in (("ok", "success"), ("err", "danger"), ("warn", "warn"),
                          ("info", "accent"), ("dim", "muted")):
            self.log_text.tag_config(tag, foreground=pal[role])
        self.ttk_style.configure("AMH.Vertical.TScrollbar", troughcolor=pal["log_bg"], background=pal["surface_alt"],
                                 bordercolor=pal["log_bg"], darkcolor=pal["surface_alt"], lightcolor=pal["surface_alt"],
                                 arrowcolor=pal["muted"], gripcount=0)
        self.ttk_style.map("AMH.Vertical.TScrollbar", background=[("active", pal["border"])])
        self.theme_menu.configure(bg=pal["surface_alt"], fg=pal["text"], activebackground=pal["surface_alt"],
                                  activeforeground=pal["text"], highlightbackground=pal["border"])
        self.theme_menu["menu"].configure(bg=pal["surface"], fg=pal["text"],
                                          activebackground=pal["accent"], activeforeground=readable_text(pal["accent"]))

        for item in self._painted:
            widget, kind, role = item[0], item[1], item[2]
            try:
                if kind == "frame":
                    border = item[3] if len(item) > 3 else False
                    widget.configure(bg=pal[role])
                    if border:
                        widget.configure(highlightbackground=pal["border"], highlightcolor=pal["border"])
                elif kind == "label":
                    widget.configure(bg=self._bg_for(widget), fg=pal[role])
                elif kind == "text":
                    pass
                elif kind == "canvas_dot":
                    widget.configure(bg=self._bg_for(widget))
            except tk.TclError:
                pass
        for btn, style in self._buttons:
            self._style_button(btn, style)
        for w in self._all_widgets(self):
            if isinstance(w, tk.Label):
                self._fix_label_bg(w)
        self._apply_state_colors()
        if save:
            self.cfg["theme"] = self.theme_key
            self.cfg["accent"] = self.accent_override
            save_config(self.cfg)

    def _all_widgets(self, w):
        for child in w.winfo_children():
            yield child
            yield from self._all_widgets(child)

    def _bg_for(self, widget):
        # couleur de fond du parent (les labels ne sont pas peints en "frame")
        try:
            parent = widget.nametowidget(widget.winfo_parent())
            return parent.cget("bg")
        except Exception:
            return self._c("bg")

    def _fix_label_bg(self, label):
        try:
            bg = self._bg_for(label)
            label.configure(bg=bg)
        except tk.TclError:
            pass

    def _style_button(self, btn, style):
        pal = self.palette
        font = btn.cget("font")
        if style == "primary":
            base, fg = pal["accent"], readable_text(pal["accent"])
            hover = mix(pal["accent"], "#FFFFFF" if readable_text(pal["accent"]) == "#FFFFFF" else "#000000", 0.12)
            btn.configure(bg=base, fg=fg, activebackground=hover, activeforeground=fg,
                          disabledforeground=mix(fg, base, 0.4))
            btn._hover_bg, btn._base_bg = hover, base
        elif style == "danger":
            base, fg = mix(pal["surface"], pal["danger"], 0.12), pal["danger"]
            hover = mix(pal["surface"], pal["danger"], 0.24)
            btn.configure(bg=base, fg=fg, activebackground=hover, activeforeground=fg)
            btn._hover_bg, btn._base_bg = hover, base
        else:
            base, fg = pal["surface_alt"], pal["text"]
            hover = mix(pal["surface_alt"], pal["text"], 0.10)
            btn.configure(bg=base, fg=fg, activebackground=hover, activeforeground=fg)
            btn._hover_bg, btn._base_bg = hover, base
        btn.configure(font=font, highlightthickness=0, bd=0, relief="flat")
        btn.bind("<Enter>", lambda e, b=btn: b.configure(bg=b._hover_bg) if b["state"] != "disabled" else None)
        btn.bind("<Leave>", lambda e, b=btn: b.configure(bg=b._base_bg) if b["state"] != "disabled" else None)

    def _apply_state_colors(self):
        pal = self.palette
        colors = {"on": pal["success"], "off": pal["muted"], "starting": pal["warn"], "conflict": pal["danger"]}
        for key, widgets in getattr(self, "cards", {}).items():
            state = self.state.get(key, ("off", ""))[0]
            try:
                widgets["dot"].itemconfigure(widgets["dot_id"], fill=colors.get(state, pal["muted"]))
                widgets["status"].configure(fg=colors.get(state, pal["muted"]))
            except tk.TclError:
                pass

    # ---------- theme / couleur
    def _on_theme_pick(self, label):
        for key, lbl in THEME_LABELS:
            if lbl == label:
                self.theme_key = key
                break
        self.apply_theme()

    def _pick_accent(self):
        initial = self.palette.get("accent", "#2563EB")
        _, hex_color = colorchooser.askcolor(color=initial, title="Choisir la couleur d'accent")
        if hex_color:
            self.accent_override = hex_color
            self.apply_theme()

    def _reset_colors(self):
        self.theme_key = "auto"
        self.accent_override = None
        self.theme_var.set(THEME_LABELS[0][1])
        self.apply_theme()

    # ---------- journal
    def log(self, text, level="info"):
        self.q.put(("log", level, text))

    def _append_log(self, text, level):
        try:
            self.log_text.configure(state="normal")
            self.log_text.insert("end", text + "\n", level)
            self.log_text.see("end")
            self.log_text.configure(state="disabled")
        except tk.TclError:
            pass

    def _update_urls(self):
        self.urls_lbl.configure(
            text=f"Application web : http://{self.ip}:{FRONT_PORT}\n"
                 f"API : http://{self.ip}:{API_PORT}/api\n"
                 f"Bureau (Tauri) : fenetre « AMH-Controle »"
        )

    # ---------- statuts
    def _start_status_thread(self):
        t = threading.Thread(target=self._status_loop, daemon=True)
        t.start()

    def _status_loop(self):
        while not self._refresh_stop:
            if self._status_lock.acquire(blocking=False):
                try:
                    snap = ServiceCheck()
                    self.q.put(("status", snap.ip, snap.state, snap.conflicts()))
                finally:
                    self._status_lock.release()
            for _ in range(30):
                if self._refresh_stop:
                    break
                time.sleep(0.2)

    def refresh_status(self):
        threading.Thread(target=self._refresh_once, daemon=True).start()

    def _refresh_once(self):
        if not self._status_lock.acquire(blocking=False):
            return
        try:
            snap = ServiceCheck()
            self.q.put(("status", snap.ip, snap.state, snap.conflicts()))
        finally:
            self._status_lock.release()

    def _apply_status(self, ip, state, conflicts):
        if ip and ip != self.ip:
            self.ip = ip
            self.ip_lbl.configure(text=ip)
            self._update_urls()
        self.state = state
        labels = {"on": "En marche", "off": "Arrete", "starting": "Demarrage...", "conflict": "Conflit"}
        for key, widgets in self.cards.items():
            st, detail = state.get(key, ("off", ""))
            widgets["status"].configure(text=labels.get(st, st))
            widgets["detail"].configure(text=detail)
            busy_or_on = self.busy or st in ("on", "conflict")
            widgets["btn"].configure(state="disabled" if busy_or_on else "normal")
        self._apply_state_colors()

    # ---------- boucle messages
    def _poll_queue(self):
        try:
            while True:
                msg = self.q.get_nowait()
                kind = msg[0]
                if kind == "log":
                    _, level, text = msg
                    self._append_log(text, level)
                elif kind == "status":
                    _, ip, state, conflicts = msg
                    self._apply_status(ip, state, conflicts)
                elif kind == "busy":
                    self._set_busy(msg[1], msg[2] if len(msg) > 2 else None)
                elif kind == "footer":
                    self.footer.configure(text=msg[1])
                elif kind == "refresh":
                    threading.Thread(target=self._refresh_once, daemon=True).start()
        except queue.Empty:
            pass
        try:
            self.after(100, self._poll_queue)
        except tk.TclError:
            pass

    def _set_busy(self, busy, footer=None):
        self.busy = busy
        state = "disabled" if busy else "normal"
        for btn, _ in self._buttons:
            if btn in (self.color_btn, self.reset_btn, self.open_top_btn, self.open_btn):
                continue
            btn.configure(state=state)
        if not busy:
            self._apply_status(self.ip, self.state, [])
        if footer:
            self.footer.configure(text=footer)

    # ---------- actions
    def open_browser(self):
        url = f"http://{self.ip}:{FRONT_PORT}"
        webbrowser.open(url)
        self.log(f"Ouverture du navigateur : {url}", "info")

    def _launch_window(self, title, cwd, *args):
        """Ouvre une nouvelle fenetre cmd /k (comme start "titre" /D dossier cmd /k ...)."""
        cmd = ["cmd", "/c", "start", title, "/D", cwd, "cmd", "/k", *args]
        subprocess.Popen(cmd, cwd=cwd, creationflags=CREATE_NEW_CONSOLE)

    def _wait_port(self, port, seconds, cancel=None):
        end = time.time() + seconds
        while time.time() < end:
            if cancel and cancel():
                return True
            if port in netstat_listeners():
                return True
            time.sleep(1)
        return port in netstat_listeners()

    def _wait_api_http(self, seconds=16):
        end = time.time() + seconds
        while time.time() < end:
            if api_responds(self.ip):
                return True
            time.sleep(1)
        return False

    def start_all(self):
        if self.busy:
            return
        self._set_busy(True, "Demarrage en cours...")
        threading.Thread(target=self._start_all_worker, daemon=True).start()

    def start_one(self, key):
        if self.busy:
            return
        self._set_busy(True, f"Demarrage : {key}...")
        threading.Thread(target=self._start_one_worker, args=(key,), daemon=True).start()

    def _check_start(self):
        snap = ServiceCheck()
        self.q.put(("status", snap.ip, snap.state, snap.conflicts()))
        return snap

    def _report_conflicts(self, snap):
        if not snap.conflicts():
            return False
        self.log("[STOP] Demarrage annule : un port est deja utilise par un autre programme.", "err")
        for key in snap.conflicts():
            detail = snap.state[key][1]
            self.log(f"       {key.upper()} : {detail}", "err")
            if key == "api":
                self.log("       Fermez la fenetre « AMH - API » ou le programme concerne, puis relancez.", "dim")
            elif key == "front":
                self.log("       Fermez le programme qui occupe le port 5173, puis relancez.", "dim")
        self.q.put(("footer", "Conflit de port : demarrage annule."))
        self.q.put(("busy", False))
        return True

    def _ensure_mysql(self, snap, have):
        if have.get("mysql") or snap.state["mysql"][0] == "on":
            self.log("[OK] MySQL : actif sur le port 3306.", "ok")
            return True
        exe, ini = find_mysqld()
        self.log("[..] MySQL n'est pas demarre. Demarrage automatique...", "info")
        if not exe:
            self.log("[ERREUR] mysqld.exe introuvable (dossier Laragon).", "err")
            return False
        cmd = ["cmd", "/c", "start", "AMH - MySQL", "/MIN", exe, f"--defaults-file={ini}"]
        subprocess.Popen(cmd, cwd=os.path.dirname(exe), creationflags=CREATE_NEW_CONSOLE)
        if self._wait_port(DB_PORT, 30):
            self.log("[OK] MySQL : demarre sur le port 3306.", "ok")
            return True
        self.log("[ERREUR] MySQL n'a pas pu demarrer : le port 3306 reste libre.", "err")
        return False

    def _ensure_api(self, snap, have):
        if have.get("api") or snap.state["api"][0] == "on":
            self.log("[OK] API AMH : deja en marche sur le port 8000.", "ok")
            return True
        self.log("[..] Demarrage de l'API dans une nouvelle fenetre...", "info")
        self._launch_window("AMH - API port 8000", os.path.join(self.root_dir, "backend"),
                            "php", "artisan", "serve:lan", f"--port={API_PORT}")
        if not self._wait_port(API_PORT, 40):
            self.log("[ERREUR] L'API n'a pas demarre dans le delai. Regardez la fenetre « AMH - API ».", "err")
            return False
        if not self._wait_api_http(16):
            self.log("[ATTENTION] L'API ecoute sur le port 8000 mais ne repond pas encore.", "warn")
        else:
            self.log(f"[OK] API demarree : http://{self.ip}:{API_PORT}", "ok")
        return True

    def _ensure_workers(self, snap, have):
        if have.get("workers") or snap.state["workers"][0] == "on":
            self.log("[OK] Queue + scheduler : deja en marche.", "ok")
            return True
        self.log("[..] Demarrage de la queue et du planificateur...", "info")
        backend = os.path.join(self.root_dir, "backend")
        self._launch_window("AMH - Queue", backend, "php", "artisan", "queue:listen", "--tries=1")
        self._launch_window("AMH - Scheduler", backend, "php", "artisan", "schedule:work")
        self.log("[OK] Queue + scheduler lances.", "ok")
        return True

    def _ensure_front(self, snap, have):
        if have.get("front"):
            self.log("[OK] Application bureau + web : deja en marche.", "ok")
            return True
        front = os.path.join(self.root_dir, "front")
        vite_on = snap.state["front"][0] == "on"
        if not vite_on:
            self.log("[..] Demarrage de l'application bureau Tauri + web...", "info")
            self._launch_window("AMH - Tauri bureau + Web", front, "npm", "run", "tauri", "dev")
            if not self._wait_port(FRONT_PORT, 120):
                self.log("[ERREUR] Le front n'a pas demarre dans le delai. Regardez la fenetre « AMH - Tauri ».", "err")
                return False
            self.log(f"[OK] Application bureau Tauri lancee. Version web : http://{self.ip}:{FRONT_PORT}", "ok")
        else:
            self.log("[..] Front Vite deja en marche. Demarrage de l'application bureau Tauri...", "info")
            self._launch_window("AMH - Tauri bureau", front, "npx", "tauri", "dev",
                                "--config", "src-tauri/tauri.dev-existing.json")
            self.log(f"[OK] Application bureau Tauri lancee. Version web : http://{self.ip}:{FRONT_PORT}", "ok")
        return True

    def _start_all_worker(self):
        self.log("=" * 52, "dim")
        self.log("AMH - Demarrage du systeme", "info")
        self.log(f"MySQL | API port {API_PORT} | queue + scheduler | Tauri + web port {FRONT_PORT}", "dim")
        self.q.put(("footer", "Verification des ports..."))
        snap = self._check_start()
        if self._report_conflicts(snap):
            return
        have = {k: snap.state[k][0] == "on" for k in snap.state}

        if not self._ensure_mysql(snap, have):
            self.q.put(("footer", "MySQL n'a pas demarre."))
            self.q.put(("busy", False))
            return
        self.q.put(("footer", "Demarrage de l'API..."))
        if not self._ensure_api(snap, have):
            self.q.put(("footer", "L'API n'a pas demarre."))
            self.q.put(("busy", False))
            return
        self.q.put(("footer", "Demarrage de la file d'attente..."))
        self._ensure_workers(snap, have)
        self.q.put(("footer", "Demarrage de l'application bureau..."))
        if not self._ensure_front(snap, have):
            self.q.put(("footer", "Le front n'a pas demarre."))
            self.q.put(("busy", False))
            return

        self.log("", "info")
        self.log("AMH est pret.", "ok")
        self.log(f"  Application web : http://{self.ip}:{FRONT_PORT}", "info")
        self.log(f"  API             : http://{self.ip}:{API_PORT}/api", "info")
        self.log("  Bureau (Tauri)  : fenetre « AMH-Controle »", "info")
        self.log("Pour tout arreter : bouton « Arreter les services » ou fermez les fenetres AMH.", "dim")
        self.open_browser()
        self.q.put(("footer", "AMH est pret. Bon travail !"))
        self.q.put(("busy", False))
        self.q.put(("refresh",))

    def _start_one_worker(self, key):
        snap = self._check_start()
        if snap.state[key][0] == "conflict":
            self._report_conflicts(snap)
            return
        if snap.state[key][0] == "on":
            self.log(f"[OK] {key} : deja en marche.", "ok")
            self.q.put(("busy", False))
            return
        have = {}
        ok = True
        if key == "mysql":
            ok = self._ensure_mysql(snap, have)
        elif key == "api":
            ok = self._ensure_api(snap, have)
        elif key == "workers":
            ok = self._ensure_workers(snap, have)
        elif key == "front":
            ok = self._ensure_front(snap, have)
        self.q.put(("footer", "Termine." if ok else "Echec du demarrage."))
        self.q.put(("busy", False))
        self.q.put(("refresh",))

    def _confirm(self, title, message, ok_text):
        dlg = tk.Toplevel(self)
        dlg.title(APP_TITLE)
        dlg.transient(self)
        dlg.resizable(False, False)
        dlg.configure(bg=self._c("surface"))
        tk.Label(dlg, text=title, font=("Segoe UI", 12, "bold"), bg=self._c("surface"),
                 fg=self._c("text")).pack(anchor="w", padx=22, pady=(18, 6))
        tk.Label(dlg, text=message, font=("Segoe UI", 10), bg=self._c("surface"), fg=self._c("muted"),
                 justify="left", wraplength=430).pack(anchor="w", padx=22, pady=(0, 14))
        row = tk.Frame(dlg, bg=self._c("surface"))
        row.pack(fill="x", padx=22, pady=(0, 18))
        result = {"ok": False}

        def close(value):
            result["ok"] = value
            dlg.destroy()

        cancel = tk.Button(row, text="Annuler", font=("Segoe UI", 9, "bold"), bd=0, relief="flat",
                           padx=16, pady=6, cursor="hand2", command=lambda: close(False))
        cancel.pack(side="right")
        self._style_button(cancel, "secondary")
        ok = tk.Button(row, text=ok_text, font=("Segoe UI", 9, "bold"), bd=0, relief="flat",
                       padx=16, pady=6, cursor="hand2", command=lambda: close(True))
        ok.pack(side="right", padx=(0, 8))
        self._style_button(ok, "danger")
        dlg.protocol("WM_DELETE_WINDOW", lambda: close(False))
        dlg.update_idletasks()
        x = self.winfo_rootx() + (self.winfo_width() - dlg.winfo_width()) // 2
        y = self.winfo_rooty() + (self.winfo_height() - dlg.winfo_height()) // 2
        dlg.geometry(f"+{max(0, x)}+{max(0, y)}")
        dlg.grab_set()
        self.wait_window(dlg)
        return result["ok"]

    def stop_all(self):
        if self.busy:
            return
        if not self._confirm(
            "Arreter les services AMH ?",
            "Cela ferme l'API (port 8000), le front (port 5173), la file d'attente, "
            "le planificateur et MySQL demarre par ce lanceur.\n\n"
            "L'application web et le bureau vont aussi s'arreter.",
            "Oui, arreter",
        ):
            return
        self._set_busy(True, "Arret des services...")
        threading.Thread(target=self._stop_worker, daemon=True).start()

    def _taskkill_tree(self, pid):
        subprocess.run(["taskkill", "/PID", str(pid), "/T", "/F"], capture_output=True,
                       creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))

    def _stop_worker(self):
        self.log("=" * 52, "dim")
        self.log("[..] Arret des services AMH...", "info")
        killed = 0
        listeners = netstat_listeners()
        for port in (API_PORT, FRONT_PORT, DB_PORT):
            for pid, _ in listeners.get(port, []):
                name = proc_name(pid)
                if port == DB_PORT and name.lower() != "mysqld.exe":
                    continue
                if port in (API_PORT, FRONT_PORT) and name.lower() in ("system", "svchost.exe"):
                    continue
                self._taskkill_tree(pid)
                killed += 1
        ps = ("Get-CimInstance Win32_Process | Where-Object { ($_.Name -eq 'php.exe' -and "
              "$_.CommandLine -match 'queue:listen|schedule:work') -or "
              "($_.Name -eq 'cmd.exe' -and $_.CommandLine -match 'AMH - (API|Queue|Scheduler|Tauri)') } "
              "| ForEach-Object { Stop-Process -Id $_.ProcessId -Force -ErrorAction SilentlyContinue }")
        subprocess.run(["powershell", "-NoProfile", "-Command", ps], capture_output=True,
                       creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        # fenetres du bureau Tauri (application AMH-Controle)
        subprocess.run(["taskkill", "/IM", "dashboardpro.exe", "/T", "/F"], capture_output=True,
                       creationflags=getattr(subprocess, "CREATE_NO_WINDOW", 0))
        time.sleep(1)
        snap = ServiceCheck()
        self.q.put(("status", snap.ip, snap.state, snap.conflicts()))
        left = [k for k, (s, _) in snap.state.items() if s == "on"]
        if left:
            self.log(f"[ATTENTION] Encore actifs : {', '.join(left)}. Fermez les fenetres AMH restantes.", "warn")
            self.q.put(("footer", "Arret partiel : verifiez les fenetres AMH."))
        else:
            self.log("[OK] Tous les services AMH sont arretes.", "ok")
            self.q.put(("footer", "Services arretes."))
        self.q.put(("busy", False))
        self.q.put(("refresh",))

    def on_close(self):
        self._refresh_stop = True
        self.destroy()

    def run(self):
        self.protocol("WM_DELETE_WINDOW", self.on_close)
        self.mainloop()


def print_check():
    snap = ServiceCheck()
    ok_all = True
    lines = []
    for key in ("mysql", "api", "workers", "front"):
        st, detail = snap.state[key]
        lines.append(f"{key:8s} {st:9s} {detail}")
        if st != "on":
            ok_all = False
    lines.append(f"ip       {snap.ip}")
    if sys.stdout is not None:
        try:
            print("\n".join(lines))
        except Exception:
            pass
    return 0 if ok_all else 1


def enable_dpi_awareness():
    if not IS_WINDOWS:
        return
    try:
        import ctypes
        try:
            ctypes.windll.shcore.SetProcessDpiAwareness(1)
        except Exception:
            ctypes.windll.user32.SetProcessDPIAware()
    except Exception:
        pass


def main():
    enable_dpi_awareness()
    if "--check" in sys.argv:
        sys.exit(print_check())
    app = AmhLauncher()
    app.run()


if __name__ == "__main__":
    main()
