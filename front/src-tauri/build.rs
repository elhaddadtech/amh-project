fn main() {
    // Re-embed the Windows icon (and window icon) whenever the icon assets change,
    // otherwise Cargo keeps the stale resource.lib from a previous build.
    println!("cargo:rerun-if-changed=icons/icon.ico");
    println!("cargo:rerun-if-changed=icons/icon.png");
    tauri_build::build()
}
