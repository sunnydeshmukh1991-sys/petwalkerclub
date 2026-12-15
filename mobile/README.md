# Pet Walker Club Android app

Expo SDK 58 (React Native). One app for pet parents and walkers; the role is chosen at login.
It talks to the website's API (`/api/v1`). All keys (Cashfree, Maps, Firebase server key) come from the admin panel.

## Build the APK on GitHub (no Android Studio needed)
1. Repo **Settings → Secrets and variables → Actions → Variables**: add `API_URL` = `https://yourdomain.com`.
2. **Secrets** (optional but needed for push notifications): `GOOGLE_SERVICES_JSON_BASE64` = your Firebase `google-services.json` encoded with base64
   (Firebase console → Project settings → Add Android app with package `com.petwalkerclub.app` → download the file).
3. **Actions → Build Android APK → Run workflow.** When it finishes, download `pet-walker-club-android` from the run page. It has the `.apk` (install on phones) and `.aab` (Play Store).

For the Play Store, also add `ANDROID_KEYSTORE_BASE64`, `ANDROID_KEYSTORE_PASSWORD`, `ANDROID_KEY_ALIAS`, `ANDROID_KEY_PASSWORD` so the AAB is signed with your upload key. Keep that keystore safe: you need the same one for every update.

## Run locally
```bash
npm install
npx expo run:android   # needs Android Studio / a device
```
Edit `app.json → expo.extra.apiUrl` to point at your website.
