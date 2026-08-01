// Prevents additional console window on Windows in release, DO NOT REMOVE!!
#![cfg_attr(not(debug_assertions), windows_subsystem = "windows")]

use std::{
    fs,
    path::PathBuf,
    process::Command,
    time::{Duration, SystemTime, UNIX_EPOCH},
};

#[tauri::command]
fn print_pdf_silent(bytes: Vec<u8>, printer_name: Option<String>) -> Result<(), String> {
    if bytes.is_empty() {
        return Err("Le fichier PDF est vide.".to_string());
    }

    let tmp_path = write_temp_pdf(&bytes).map_err(|e| format!("Création du PDF temporaire impossible: {e}"))?;
    let print_result = print_pdf_file(&tmp_path, printer_name.as_deref());
    schedule_temp_file_cleanup(tmp_path);
    print_result
}

#[tauri::command]
fn list_printers() -> Result<Vec<String>, String> {
    #[cfg(target_os = "windows")]
    {
        let script = "Get-Printer | Select-Object -ExpandProperty Name";
        let out = Command::new("powershell")
            .args(["-NoProfile", "-NonInteractive", "-ExecutionPolicy", "Bypass", "-Command", script])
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

fn print_pdf_file(path: &PathBuf, printer_name: Option<&str>) -> Result<(), String> {
    #[cfg(target_os = "windows")]
    {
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

    let status = Command::new("powershell")
        .args(["-NoProfile", "-NonInteractive", "-ExecutionPolicy", "Bypass", "-Command", &script])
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

fn main() {
    tauri::Builder::default()
        .plugin(tauri_plugin_updater::Builder::new().build())
        .plugin(tauri_plugin_process::init())
        .invoke_handler(tauri::generate_handler![print_pdf_silent, list_printers])
        .run(tauri::generate_context!())
        .expect("error while running tauri application");
}
