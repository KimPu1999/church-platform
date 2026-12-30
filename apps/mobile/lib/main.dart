import 'dart:convert';

import 'package:flutter/material.dart';
import 'package:http/http.dart' as http;
import 'package:shared_preferences/shared_preferences.dart';

const apiUrl = String.fromEnvironment('API_URL', defaultValue: 'http://127.0.0.1:8001/api');
const ybcRed = Color(0xFFC8102E);
const ybcYellow = Color(0xFFFFD000);
const ybcBackground = Color(0xFFF1F2F3);

class YbcApi {
  String? token;

  Future<void> loadToken() async => token = (await SharedPreferences.getInstance()).getString('ybc_token');
  Future<void> saveToken(String value) async { token = value; await (await SharedPreferences.getInstance()).setString('ybc_token', value); }
  Future<void> clearToken() async { token = null; await (await SharedPreferences.getInstance()).remove('ybc_token'); }
  Future<Map<String, dynamic>> get(String path) => _request('GET', path);
  Future<Map<String, dynamic>> post(String path, {Map<String, dynamic>? body}) => _request('POST', path, body: body);

  Future<Map<String, dynamic>> _request(String method, String path, {Map<String, dynamic>? body}) async {
    final headers = <String, String>{'Accept': 'application/json', if (body != null) 'Content-Type': 'application/json', if (token != null) 'Authorization': 'Bearer $token'};
    final response = method == 'GET' ? await http.get(Uri.parse('$apiUrl$path'), headers: headers) : await http.post(Uri.parse('$apiUrl$path'), headers: headers, body: jsonEncode(body ?? {}));
    final decoded = response.body.isEmpty ? <String, dynamic>{} : jsonDecode(response.body) as Map<String, dynamic>;
    if (response.statusCode >= 400) {
      final errors = decoded['errors'];
      final detail = errors is Map ? errors.values.expand((value) => value is List ? value : [value]).join(' ') : null;
      throw Exception(decoded['message'] ?? detail ?? 'The church API request failed.');
    }
    return decoded;
  }

  Future<Map<String, dynamic>> login(String email, String password) => post('/v1/mobile/auth/login', body: {'email': email, 'password': password});
  Future<Map<String, dynamic>> verifyMfa(String challenge, String code) => post('/v1/mobile/auth/mfa', body: {'challenge': challenge, 'code': code});
  Future<void> logout() async { if (token != null) { try { await post('/v1/mobile/auth/logout'); } finally { await clearToken(); } } }
}

void main() => runApp(const YbcApp());

class YbcApp extends StatefulWidget {
  const YbcApp({super.key});
  @override State<YbcApp> createState() => _YbcAppState();
}

class _YbcAppState extends State<YbcApp> {
  final api = YbcApi();
  bool ready = false;
  @override void initState() { super.initState(); api.loadToken().then((_) { if (mounted) setState(() => ready = true); }); }
  @override Widget build(BuildContext context) => MaterialApp(
        title: 'YBC Church Platform', debugShowCheckedModeBanner: false,
        theme: ThemeData(colorScheme: ColorScheme.fromSeed(seedColor: ybcRed), scaffoldBackgroundColor: ybcBackground, useMaterial3: true, inputDecorationTheme: InputDecorationTheme(filled: true, fillColor: Colors.white, border: OutlineInputBorder(borderRadius: BorderRadius.circular(12)))),
        home: !ready ? const SplashScreen() : api.token == null ? LoginScreen(api: api, onLoggedIn: () => setState(() {})) : MemberShell(api: api, onLogout: () => setState(() {})),
      );
}

class SplashScreen extends StatelessWidget { const SplashScreen({super.key}); @override Widget build(BuildContext context) => const Scaffold(body: Center(child: CircularProgressIndicator(color: ybcRed))); }

class LoginScreen extends StatefulWidget {
  const LoginScreen({required this.api, required this.onLoggedIn, super.key});
  final YbcApi api;
  final VoidCallback onLoggedIn;
  @override State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final email = TextEditingController(); final password = TextEditingController(); final code = TextEditingController();
  String? challenge; String? error; bool busy = false;
  Future<void> submit() async {
    setState(() { busy = true; error = null; });
    try {
      final result = challenge == null ? await widget.api.login(email.text.trim(), password.text) : await widget.api.verifyMfa(challenge!, code.text.trim());
      if (result['mfa_required'] == true) { setState(() => challenge = result['challenge'] as String?); } else {
        final token = (result['data'] as Map<String, dynamic>?)?['token'] as String?;
        if (token == null) throw Exception('The login response did not contain a session token.');
        await widget.api.saveToken(token); widget.onLoggedIn();
      }
    } catch (exception) { if (mounted) setState(() => error = exception.toString().replaceFirst('Exception: ', '')); }
    finally { if (mounted) setState(() => busy = false); }
  }
  @override Widget build(BuildContext context) => Scaffold(body: SafeArea(child: Center(child: SingleChildScrollView(padding: const EdgeInsets.all(24), child: ConstrainedBox(constraints: const BoxConstraints(maxWidth: 440), child: Card(elevation: 0, child: Padding(padding: const EdgeInsets.all(24), child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: [const _YbcMark(), const SizedBox(height: 8), const Text('Member Portal', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)), const Text('Sign in to your Yangon Baptist Church account.'), const SizedBox(height: 28), TextField(controller: email, keyboardType: TextInputType.emailAddress, decoration: const InputDecoration(labelText: 'Email', prefixIcon: Icon(Icons.email_outlined))), const SizedBox(height: 12), if (challenge == null) TextField(controller: password, obscureText: true, decoration: const InputDecoration(labelText: 'Password', prefixIcon: Icon(Icons.lock_outline))) else TextField(controller: code, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Authenticator or recovery code', prefixIcon: Icon(Icons.shield_outlined))), if (error != null) Padding(padding: const EdgeInsets.only(top: 12), child: Text(error!, style: const TextStyle(color: Colors.red))), const SizedBox(height: 20), FilledButton(onPressed: busy ? null : submit, child: Text(busy ? 'Please wait…' : challenge == null ? 'Sign in' : 'Verify MFA')), if (challenge != null) TextButton(onPressed: busy ? null : () => setState(() => challenge = null), child: const Text('Start login again'))]))))))));
}

class MemberShell extends StatefulWidget {
  const MemberShell({required this.api, required this.onLogout, super.key});
  final YbcApi api; final VoidCallback onLogout;
  @override State<MemberShell> createState() => _MemberShellState();
}

class _MemberShellState extends State<MemberShell> {
  int tab = 0; bool loading = true; String? error; Map<String, dynamic>? dashboard; List<dynamic> events = []; List<dynamic> announcements = []; Map<String, dynamic>? profile;
  @override void initState() { super.initState(); load(); }
  Future<void> load() async {
    setState(() { loading = true; error = null; });
    try {
      final dashboardResponse = await widget.api.get('/v1/member/dashboard'); final data = dashboardResponse['data'];
      if (data is! Map) throw Exception('The member dashboard response is invalid.');
      final results = await Future.wait([widget.api.get('/v1/member/events?per_page=10'), widget.api.get('/v1/member/announcements?per_page=10'), widget.api.get('/v1/member/profile')]);
      if (!mounted) return;
      setState(() { dashboard = Map<String, dynamic>.from(data); events = _paginatedRows(results[0]); announcements = _paginatedRows(results[1]); profile = _dataMap(results[2]); });
    } catch (exception) { if (mounted) setState(() => error = exception.toString().replaceFirst('Exception: ', '')); }
    finally { if (mounted) setState(() => loading = false); }
  }
  Future<void> logout() async { await widget.api.logout(); widget.onLogout(); }
  @override Widget build(BuildContext context) {
    final pages = [_dashboard(), _events(), _announcements(), _profile()];
    return Scaffold(appBar: AppBar(title: const Row(children: [_YbcMiniMark(), SizedBox(width: 10), Text('YBC Member Portal')]), actions: [IconButton(onPressed: logout, icon: const Icon(Icons.logout), tooltip: 'Log out')]), body: RefreshIndicator(onRefresh: load, child: ListView(padding: const EdgeInsets.all(16), children: [if (error != null) _ErrorCard(message: error!, onRetry: load), if (loading) const LinearProgressIndicator(color: ybcRed), pages[tab]])), bottomNavigationBar: NavigationBar(selectedIndex: tab, onDestinationSelected: (value) => setState(() => tab = value), destinations: const [NavigationDestination(icon: Icon(Icons.home_outlined), selectedIcon: Icon(Icons.home), label: 'Home'), NavigationDestination(icon: Icon(Icons.event_outlined), label: 'Events'), NavigationDestination(icon: Icon(Icons.campaign_outlined), label: 'News'), NavigationDestination(icon: Icon(Icons.person_outline), label: 'Profile')]));
  }
  Widget _dashboard() {
    final member = _map(dashboard?['member']); final attendance = _map(dashboard?['attendance_summary']); final fellowship = _firstFellowshipName(dashboard?['fellowships']); final name = _displayName(member);
    if (dashboard == null) return _UnlinkedState(message: error ?? 'Your member dashboard is not available.');
    return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(name.isEmpty ? 'Welcome to YBC' : 'Welcome, $name', style: const TextStyle(fontSize: 27, fontWeight: FontWeight.w900)), const Text('Yangon Baptist Church member dashboard.'), const SizedBox(height: 20), _StatGrid(items: [_Stat('My fellowship', fellowship.isEmpty ? 'Not assigned' : fellowship, Icons.groups_outlined, ybcRed), _Stat('Attendance', '${attendance['present'] ?? 0}', Icons.how_to_reg_outlined, ybcYellow), _Stat('Upcoming events', '${_list(dashboard?['upcoming_events']).length}', Icons.event_outlined, ybcRed), _Stat('Prayer requests', '${dashboard?['prayer_requests_count'] ?? 0}', Icons.favorite_border, ybcYellow)]), const SizedBox(height: 18), _Section(title: 'My attendance', child: Text('${attendance['present'] ?? 0} present of ${attendance['total'] ?? 0} recorded attendance entries.')), const SizedBox(height: 12), _Section(title: 'Latest announcements', child: _rows(announcements, Icons.campaign_outlined, 'No announcements available.'))]);
  }
  Widget _events() => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [const Text('Upcoming events', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w900)), const SizedBox(height: 12), _rows(events, Icons.event_outlined, 'No upcoming events are published.')]);
  Widget _announcements() => Column(crossAxisAlignment: CrossAxisAlignment.start, children: [const Text('Church announcements', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w900)), const SizedBox(height: 12), _rows(announcements, Icons.campaign_outlined, 'No announcements are available.')]);
  Widget _profile() { final member = _map(profile?['member']); final user = _map(profile?['user']); if (profile == null) return _UnlinkedState(message: error ?? 'Your profile is not available.'); return Column(crossAxisAlignment: CrossAxisAlignment.start, children: [const Text('My profile', style: TextStyle(fontSize: 26, fontWeight: FontWeight.w900)), const SizedBox(height: 12), _Section(title: _displayName(member), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('Member ID: ${member['member_no'] ?? '—'}'), Text('Status: ${member['status'] ?? '—'}'), Text('Email: ${user['email'] ?? '—'}'), Text('Phone: ${member['phone'] ?? user['phone'] ?? '—'}')])), const SizedBox(height: 12), _Section(title: 'Account security', child: const Text('MFA is enforced by the church API when enabled. Biometric login is not available in this build.'))]); }
  Widget _rows(List<dynamic> rows, IconData icon, String empty) => rows.isEmpty ? Card(child: ListTile(title: Text(empty))) : Column(children: rows.take(10).map((row) { final item = _map(row); return Card(child: ListTile(leading: Icon(icon, color: ybcRed), title: Text('${item['title'] ?? item['name'] ?? 'Church update'}'), subtitle: Text('${item['description'] ?? item['excerpt'] ?? item['starts_at'] ?? item['published_at'] ?? ''}'))); }).toList());
}

class _YbcMark extends StatelessWidget { const _YbcMark(); @override Widget build(BuildContext context) => const Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text('YBC', style: TextStyle(fontSize: 42, fontWeight: FontWeight.w900, color: ybcRed)), Text('Yangon Baptist Church', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold))]); }
class _YbcMiniMark extends StatelessWidget { const _YbcMiniMark(); @override Widget build(BuildContext context) => const CircleAvatar(radius: 16, backgroundColor: ybcRed, child: Text('YBC', style: TextStyle(color: Colors.white, fontSize: 9, fontWeight: FontWeight.bold))); }
class _Stat { const _Stat(this.label, this.value, this.icon, this.color); final String label; final String value; final IconData icon; final Color color; }
class _StatGrid extends StatelessWidget { const _StatGrid({required this.items}); final List<_Stat> items; @override Widget build(BuildContext context) => GridView.count(crossAxisCount: 2, shrinkWrap: true, physics: const NeverScrollableScrollPhysics(), crossAxisSpacing: 10, mainAxisSpacing: 10, childAspectRatio: 1.2, children: items.map((item) => Card(child: Padding(padding: const EdgeInsets.all(14), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [CircleAvatar(backgroundColor: item.color, foregroundColor: item.color == ybcYellow ? Colors.black : Colors.white, child: Icon(item.icon)), const Spacer(), Text(item.label, style: const TextStyle(fontWeight: FontWeight.bold)), Text(item.value, maxLines: 1, overflow: TextOverflow.ellipsis, style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900))])))).toList()); }
class _Section extends StatelessWidget { const _Section({required this.title, required this.child}); final String title; final Widget child; @override Widget build(BuildContext context) => Card(child: Padding(padding: const EdgeInsets.all(16), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [Text(title, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w900)), const SizedBox(height: 8), child]))); }
class _ErrorCard extends StatelessWidget { const _ErrorCard({required this.message, required this.onRetry}); final String message; final Future<void> Function() onRetry; @override Widget build(BuildContext context) => Card(color: Colors.red.shade50, child: ListTile(leading: const Icon(Icons.error_outline, color: Colors.red), title: Text(message), trailing: IconButton(onPressed: onRetry, icon: const Icon(Icons.refresh)))); }
class _UnlinkedState extends StatelessWidget { const _UnlinkedState({required this.message}); final String message; @override Widget build(BuildContext context) => Card(child: Padding(padding: const EdgeInsets.all(20), child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: [const Icon(Icons.person_off_outlined, color: ybcRed, size: 34), const SizedBox(height: 12), const Text('Member profile unavailable', style: TextStyle(fontSize: 18, fontWeight: FontWeight.bold)), const SizedBox(height: 8), Text(message), const SizedBox(height: 8), const Text('Please contact the church office if your account should be linked.')]))); }

Map<String, dynamic> _map(dynamic value) => value is Map ? Map<String, dynamic>.from(value) : <String, dynamic>{};
Map<String, dynamic>? _dataMap(Map<String, dynamic> response) { final value = response['data']; return value is Map ? Map<String, dynamic>.from(value) : null; }
List<dynamic> _list(dynamic value) => value is List ? value : <dynamic>[];
List<dynamic> _paginatedRows(Map<String, dynamic> response) { final data = response['data']; if (data is Map && data['data'] is List) return data['data'] as List<dynamic>; return _list(data); }
String _displayName(Map<String, dynamic> member) => [member['first_name'], member['last_name']].whereType<String>().where((part) => part.trim().isNotEmpty).join(' ');
String _firstFellowshipName(dynamic value) { final rows = _list(value); if (rows.isEmpty) return ''; final first = _map(rows.first); final fellowship = _map(first['fellowship']); return '${fellowship['name'] ?? first['name'] ?? ''}'; }
