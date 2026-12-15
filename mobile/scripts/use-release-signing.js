// Switches the generated android/app/build.gradle to sign release builds with the uploaded keystore.
const fs = require('fs');
const f = 'android/app/build.gradle';
let g = fs.readFileSync(f, 'utf8');
if (!g.includes('PWC_STORE_FILE')) {
  g = g.replace(/signingConfigs\s*\{/, `signingConfigs {
        release {
            storeFile file(PWC_STORE_FILE)
            storePassword PWC_STORE_PASSWORD
            keyAlias PWC_KEY_ALIAS
            keyPassword PWC_KEY_PASSWORD
        }`);
  g = g.replace(/(release\s*\{[^}]*?)signingConfig\s+signingConfigs\.debug/s, '$1signingConfig signingConfigs.release');
  fs.writeFileSync(f, g);
  console.log('Release signing enabled');
}
