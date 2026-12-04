# CTTC Smart Student Attendance Mobile App (`mobile-app`)

100% Open-Source Flutter Native Student Attendance App for Android & iOS (`erp.cttc.gov.in`).

## Open-Source Dependencies (`₹0` Licensing)
- **Maps:** `flutter_map` (`BSD-3-Clause`) + `latlong2` + OpenStreetMap tiles (zero Google Maps SDK billing)
- **Camera & QR Fallback:** `camera` (`BSD-3-Clause`), `mobile_scanner` (`BSD-3-Clause`)
- **Geolocation & Permissions:** `geolocator` (`MIT`), `permission_handler` (`MIT`)
- **Device Security & Crypto:** `cryptography` (`Apache 2.0`, ECDSA P-256), `flutter_secure_storage` (`BSD-3-Clause`), `local_auth` (`BSD-3-Clause`)
- **Networking:** `dio` (`MIT`) with Sanctum/Bearer token, rotating refresh token, `X-Device-Id`, `X-Device-Signature`, and SPKI SHA-256 certificate pinning scaffold

## Setup & Build Instructions

```bash
cd mobile-app
flutter pub get
flutter analyze
```

### Android Native Configuration
1. **Permissions (`android/app/src/main/AndroidManifest.xml`):**
   - Add `CAMERA`, `ACCESS_FINE_LOCATION`, `ACCESS_COARSE_LOCATION`, `INTERNET`, `USE_BIOMETRIC`.
2. **SPKI Certificate Pinning (`android/app/src/main/res/xml/network_security_config.xml`):**
   - Pin leaf + backup CA SHA-256 SPKI hashes for `erp.cttc.gov.in`, and update `ApiClient.pinnedSpkiSha256Base64` in `lib/services/api_client.dart`.
3. **Google Play Integrity (`StandardIntegrityManager`):**
   - Add `com.google.android.play:integrity` to `android/app/build.gradle` and implement the `in.gov.cttc.erp.attendance/integrity` `MethodChannel` in `MainActivity.kt` (`preparePlayIntegrity`, `requestStandardIntegrityToken`, `checkDeviceSecuritySignals`).

### iOS Native Configuration
1. **Permissions (`ios/Runner/Info.plist`):**
   - Set `NSCameraUsageDescription`, `NSLocationWhenInUseUsageDescription`, and `NSFaceIDUsageDescription`.
2. **Apple App Attest (`DCAppAttestService`):**
   - Enable the App Attest capability in Xcode and implement `isAppAttestSupported`, `attestIosKey`, `generateIosAssertion`, and `checkDeviceSecuritySignals` on `in.gov.cttc.erp.attendance/integrity` in `AppDelegate.swift`.

### Build Release Artifacts
```bash
flutter build apk --release
flutter build appbundle --release
# On macOS for iOS:
flutter build ipa --release
```
