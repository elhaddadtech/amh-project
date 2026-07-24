# Release Workflow

## Étapes complètes pour publier une mise à jour

```bash
# 1. Coder et pusher les changements
git add -A
git commit -m "description des changements"
git push

# 2. Build release (.exe + .apk + latest.json)
cd front
npm run release

# 3. Commiter les fichiers modifiés par le script
cd ..
git add -A
git commit -m "release v1.0.x"

# 4. Créer et pusher le tag
git tag v1.0.x
git push origin v1.0.x

# 5. Aller sur GitHub → Releases → New release
#    - Sélectionner le tag v1.0.x
#    - Attacher les 3 fichiers générés :
#       * front/src-tauri/target/release/bundle/nsis/AMH-Contrôle_*.nsis.zip
#       * front/android/app/build/outputs/apk/debug/AMH-Controle_*.apk
#       * front/src-tauri/latest.json
#    - Publier
```

Les utilisateurs recevront la mise à jour automatiquement au prochain démarrage de l'application.
