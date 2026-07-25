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

# 4. Créer et pusher le tag sur le repo principal
git tag v1.0.x
git push origin v1.0.x

# 5. Le script build-all.js publie automatiquement sur
#    https://github.com/elhaddadtech/amh-controle-releases
#    Vérifier que le push a bien fonctionné :
cd ../amh-controle-releases
git pull
```

L'URL de `latest.json` utilisée par l'app :
`https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/latest.json`

Les utilisateurs recevront la mise à jour automatiquement au prochain démarrage de l'application.
