/// Where the app finds schools (the platform host answers the school lookup only;
/// each school's own address answers everything else, given by the lookup).
///
/// For a local server:
///   flutter run --dart-define=EDUSYS_PLATFORM=http://edusys_ng.test/api/v1/
/// (an Android emulator reaches the computer at 10.0.2.2, with the host names in its hosts file,
/// or use a real phone on the same network).
const String platformApi = String.fromEnvironment(
  'EDUSYS_PLATFORM',
  defaultValue: 'https://edusys.ng/api/v1/',
);

const String appVersion = '1.0.0';

/// The app's privacy policy and account deletion pages, on the platform's website (controllers/Appinfo.php).
String get privacyUrl => platformApi.replaceFirst(RegExp(r'api/v1/?$'), 'app/privacy');
String get deleteAccountUrl => platformApi.replaceFirst(RegExp(r'api/v1/?$'), 'app/delete-account');
