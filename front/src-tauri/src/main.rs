// Prevents additional console window on Windows in release, DO NOT REMOVE!!
#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use std::{
    fs,
    path::PathBuf,
    process::Command,
    time::{Duration, SystemTime, UNIX_EPOCH},
};

use tauri::Manager;

/// Empêche l'ouverture d'une fenêtre console Windows lors du lancement de PowerShell.
#[cfg(target_os = "windows")]
const CREATE_NO_WINDOW: u32 = 0x0800_0000;

/// Commande PowerShell invisible (aucune fenêtre console qui clignote à l'écran).
fn powershell_command(script: &str) -> Command {
    let mut cmd = Command::new("powershell");
    cmd.args(["-NoProfile", "-NonInteractive", "-ExecutionPolicy", "Bypass", "-Command", script]);
    #[cfg(target_os = "windows")]
    {
        use std::os::windows::process::CommandExt;
        cmd.creation_flags(CREATE_NO_WINDOW);
    }
    cmd
}

#[tauri::command(async)]
fn print_pdf_silent(app: tauri::AppHandle, bytes: Vec<u8>, printer_name: Option<String>) -> Result<(), String> {
    if bytes.is_empty() {
        return Err("Le fichier PDF est vide.".to_string());
    }

    let tmp_path = write_temp_pdf(&bytes).map_err(|e| format!("Création du PDF temporaire impossible: {e}"))?;
    let print_result = print_pdf_file(&app, &tmp_path, printer_name.as_deref());
    schedule_temp_file_cleanup(tmp_path);
    print_result
}

#[tauri::command(async)]
fn list_printers() -> Result<Vec<String>, String> {
    #[cfg(target_os = "windows")]
    {
        let script = "Get-Printer | Select-Object -ExpandProperty Name";
        let out = powershell_command(script)
            .output()
            .map_err(|e| format!("Lecture imprimantes Windows impossible: {e}"))?;
        if !out.status.success() {
            return Err("Impossible de lire la liste des imprimantes (Windows).".to_string());
        }
        let text = String::from_utf8_lossy(&out.stdout);
        let list = text
            .lines()
            .map(|s| s.trim())
            .filter(|s| !s.is_empty())
            .map(ToOwned::to_owned)
            .collect::<Vec<_>>();
        return Ok(list);
    }

    #[cfg(any(target_os = "linux", target_os = "macos"))]
    {
        let out = Command::new("lpstat")
            .arg("-a")
            .output()
            .map_err(|e| format!("Lecture imprimantes système impossible: {e}"))?;
        if !out.status.success() {
            return Err("Impossible de lire la liste des imprimantes.".to_string());
        }
        let text = String::from_utf8_lossy(&out.stdout);
        let list = text
            .lines()
            .filter_map(|line| line.split_whitespace().next())
            .map(str::trim)
            .filter(|s| !s.is_empty())
            .map(ToOwned::to_owned)
            .collect::<Vec<_>>();
        return Ok(list);
    }
}

fn write_temp_pdf(bytes: &[u8]) -> Result<PathBuf, std::io::Error> {
    let mut path = std::env::temp_dir();
    let ts = SystemTime::now()
        .duration_since(UNIX_EPOCH)
        .map(|d| d.as_millis())
        .unwrap_or(0);
    path.push(format!("amh-print-{ts}.pdf"));
    fs::write(&path, bytes)?;
    Ok(path)
}

fn schedule_temp_file_cleanup(path: PathBuf) {
    std::thread::spawn(move || {
        std::thread::sleep(Duration::from_secs(120));
        let _ = fs::remove_file(path);
    });
}

fn print_pdf_file(app: &tauri::AppHandle, path: &PathBuf, printer_name: Option<&str>) -> Result<(), String> {
    #[cfg(target_os = "windows")]
    {
        if let Some(sumatra) = find_sumatra_pdf(app) {
            return print_pdf_with_sumatra(&sumatra, path, printer_name);
        }
        print_pdf_windows(path, printer_name)
    }

    #[cfg(target_os = "linux")]
    {
        print_pdf_posix(path, printer_name)
    }

    #[cfg(target_os = "macos")]
    {
        print_pdf_posix(path, printer_name)
    }
}

/// Localise SumatraPDF portable (ressource embarquée dans l'application).
#[cfg(target_os = "windows")]
fn find_sumatra_pdf(app: &tauri::AppHandle) -> Option<PathBuf> {
    let mut candidates: Vec<PathBuf> = Vec::new();
    if let Ok(dir) = app.path().resource_dir() {
        candidates.push(dir.join("binaries").join("SumatraPDF.exe"));
    }
    if let Ok(exe) = std::env::current_exe() {
        if let Some(dir) = exe.parent() {
            candidates.push(dir.join("binaries").join("SumatraPDF.exe"));
        }
    }
    candidates.push(PathBuf::from(env!("CARGO_MANIFEST_DIR")).join("binaries").join("SumatraPDF.exe"));
    candidates.into_iter().find(|p| p.is_file())
}

/// Impression silencieuse directe via SumatraPDF (sans PowerShell ni navigateur).
#[cfg(target_os = "windows")]
fn print_pdf_with_sumatra(sumatra: &PathBuf, path: &PathBuf, printer_name: Option<&str>) -> Result<(), String> {
    let mut cmd = Command::new(sumatra);
    match printer_name.map(str::trim).filter(|s| !s.is_empty()) {
        Some(printer) => {
            cmd.args(["-print-to", printer]);
        }
        None => {
            cmd.arg("-print-to-default");
        }
    }
    cmd.args(["-silent", "-exit-when-done"]);
    cmd.arg(path.as_os_str());
    #[cfg(target_os = "windows")]
    {
        use std::os::windows::process::CommandExt;
        cmd.creation_flags(CREATE_NO_WINDOW);
    }

    let mut child = cmd
        .spawn()
        .map_err(|e| format!("Lancement de SumatraPDF impossible: {e}"))?;

    // Attend la fin de l'envoi au spouleur (30 s maximum).
    let deadline = std::time::Instant::now() + Duration::from_secs(30);
    loop {
        match child.try_wait() {
            Ok(Some(status)) => {
                if status.success() {
                    return Ok(());
                }
                return Err(format!("SumatraPDF n'a pas pu imprimer (code {:?}).", status.code()));
            }
            Ok(None) => {
                if std::time::Instant::now() >= deadline {
                    let _ = child.kill();
                    return Err("L'impression a dépassé 30 secondes.".to_string());
                }
                std::thread::sleep(Duration::from_millis(50));
            }
            Err(e) => return Err(format!("Suivi de l'impression impossible: {e}")),
        }
    }
}

#[cfg(target_os = "windows")]
fn print_pdf_windows(path: &PathBuf, printer_name: Option<&str>) -> Result<(), String> {
    let escaped_path = path.to_string_lossy().replace('\'', "''");
    let script = if let Some(printer) = printer_name {
        let escaped_printer = printer.replace('\'', "''");
        format!(
            "Start-Process -FilePath '{escaped_path}' -Verb PrintTo -ArgumentList '\"{escaped_printer}\"' -WindowStyle Hidden"
        )
    } else {
        format!("Start-Process -FilePath '{escaped_path}' -Verb Print -WindowStyle Hidden")
    };

    let status = powershell_command(&script)
        .status()
        .map_err(|e| format!("Lancement impression Windows impossible: {e}"))?;

    if !status.success() {
        return Err("L'impression a échoué (Windows).".to_string());
    }

    Ok(())
}

#[cfg(any(target_os = "linux", target_os = "macos"))]
fn print_pdf_posix(path: &PathBuf, printer_name: Option<&str>) -> Result<(), String> {
    let mut cmd = Command::new("lp");
    if let Some(printer) = printer_name {
        cmd.args(["-d", printer]);
    }
    cmd.arg(path.as_os_str());

    let status = cmd
        .status()
        .map_err(|e| format!("Lancement impression système impossible: {e}"))?;

    if !status.success() {
        return Err("L'impression a échoué.".to_string());
    }

    Ok(())
}

/// Affiche la fenêtre principale et ferme l'écran de démarrage.
fn reveal_main_window(app: &tauri::AppHandle) {
    if let Some(main) = app.get_webview_window("main") {
        let _ = main.show();
        let _ = main.set_focus();
    }
    if let Some(splash) = app.get_webview_window("splashscreen") {
        let _ = splash.close();
    }
}

/// Télécharge un fichier partagé dans le dossier Téléchargements puis l'ouvre.
#[tauri::command(async)]
fn download_shared_file(url: String, file_name: String) -> Result<String, String> {
    let mut dest_dir = dirs_download_path();
    dest_dir.push("AMH");
    fs::create_dir_all(&dest_dir).map_err(|e| format!("Création dossier impossible: {e}"))?;
    let safe_name = file_name.replace(['/', '\\', ':', '*', '?', '"', '<', '>', '|'], "_");
    let dest = dest_dir.join(if safe_name.is_empty() { "fichier".to_string() } else { safe_name });

    #[cfg(target_os = "windows")]
    {
        let ps_url = url.replace('\'', "''");
        let ps_dest = dest.to_string_lossy().replace('\'', "''");
        let script = format!(
            "$ErrorActionPreference = 'Stop'; Invoke-WebRequest -Uri '{}' -OutFile '{}' -UseBasicParsing",
            ps_url, ps_dest
        );
        let status = powershell_command(&script)
            .status()
            .map_err(|e| format!("Téléchargement impossible: {e}"))?;
        if !status.success() {
            let _ = fs::remove_file(&dest);
            return Err("Le téléchargement a échoué.".to_string());
        }
        ensure_non_empty_download(&dest)?;
        let _ = Command::new("cmd")
            .args(["/C", "start", "", &dest.to_string_lossy()])
            .spawn();
        return Ok(dest.to_string_lossy().to_string());
    }

    #[cfg(any(target_os = "linux", target_os = "macos"))]
    {
        let status = Command::new("curl")
            .args(["-f", "-L", "-o", &dest.to_string_lossy(), &url])
            .status()
            .map_err(|e| format!("Téléchargement impossible: {e}"))?;
        if !status.success() {
            let _ = fs::remove_file(&dest);
            return Err("Le téléchargement a échoué.".to_string());
        }
        ensure_non_empty_download(&dest)?;
        let _ = Command::new("xdg-open")
            .arg(&dest)
            .spawn();
        return Ok(dest.to_string_lossy().to_string());
    }
}

fn ensure_non_empty_download(dest: &PathBuf) -> Result<(), String> {
    let size = fs::metadata(dest).map(|m| m.len()).unwrap_or(0);
    if size == 0 {
        let _ = fs::remove_file(dest);
        return Err(
            "Le fichier téléchargé est vide : vérifiez que le fichier existe sur le serveur."
                .to_string(),
        );
    }
    Ok(())
}

fn dirs_download_path() -> PathBuf {
    if let Some(home) = std::env::var_os("USERPROFILE") {
        let mut p = PathBuf::from(home);
        p.push("Downloads");
        return p;
    }
    if let Some(home) = std::env::var_os("HOME") {
        let mut p = PathBuf::from(home);
        p.push("Downloads");
        return p;
    }
    std::env::temp_dir()
}

/// Appelé par le front quand l'application est prête : bascule splash → application.
#[tauri::command]
fn app_ready(app: tauri::AppHandle) {
    reveal_main_window(&app);
}

fn main() {
    tauri::Builder::default()
        .plugin(tauri_plugin_shell::init())
        .plugin(tauri_plugin_updater::Builder::new().build())
        .plugin(tauri_plugin_process::init())
        .invoke_handler(tauri::generate_handler![print_pdf_silent, list_printers, app_ready, download_shared_file])
        .setup(|app| {
            // Filet de sécurité : si le front ne signale pas son prêt (erreur JS…),
            // la fenêtre principale est affichée au bout de 6 s et le splash est fermé.
            let handle = app.handle().clone();
            std::thread::spawn(move || {
                std::thread::sleep(Duration::from_secs(6));
                let still_hidden = handle
                    .get_webview_window("main")
                    .and_then(|w| w.is_visible().ok())
                    .map(|v| !v)
                    .unwrap_or(false);
                if still_hidden {
                    reveal_main_window(&handle);
                } else if let Some(splash) = handle.get_webview_window("splashscreen") {
                    let _ = splash.close();
                }
            });
            Ok(())
        })
        .run(tauri::generate_context!())
        .expect("error while running tauri application");
}
