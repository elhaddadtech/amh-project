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

## Tester une release sans publier

Pour produire les artefacts réels (.exe signé, .apk, `latest.json` local) **sans rien
pousser** sur le dépôt public ni créer de tag :

```bash
cd front
npm run release -- 2.0.0 "notes" --no-publish
```

Le flag `--no-publish` exécute toutes les étapes de build (Vite, Tauri signé,
Capacitor/APK, génération de `latest.json`) mais ignore la copie vers
`../amh-controle-releases` et le `git commit && git push`. Une fois les artefacts
validés, relancer la commande **sans** le flag pour publier définitivement.

Le script ne signe et n'annonce qu'un `.exe` / un `.apk` **produit par le build en
cours**. Si Gradle échoue (par exemple un timeout de téléchargement Maven), la
plateforme `android` est omise du `latest.json` local : aucun ancien APK n'est
recopié sous le nouveau numéro de version. Réessayer la commande une fois le réseau
rétabli, ou builder l'APK depuis Android Studio puis relancer la release.

Selon la version d'AGP, Gradle nomme l'APK de debug `app-debug.apk` ou
`app-debug_V<version>.apk`. Le script accepte les deux noms mais vérifie toujours
`output-metadata.json` (`versionName` et `outputFile`) avant copie et signature.

En cas de téléchargements Maven instables, un dépôt local de secours est configuré
dans `front/android/build.gradle` (`android/.local-maven/`, ignoré par Git). Les
artefacts manquants peuvent y être déposés manuellement ; les timeouts HTTP Gradle
ont aussi été allongés dans `front/android/gradle.properties`.

L'URL de `latest.json` utilisée par l'app :
`https://raw.githubusercontent.com/elhaddadtech/amh-controle-releases/main/latest.json`

Les utilisateurs recevront la mise à jour automatiquement au prochain démarrage de l'application.
