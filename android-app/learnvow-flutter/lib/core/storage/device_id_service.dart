import 'package:device_info_plus/device_info_plus.dart';
import 'package:uuid/uuid.dart';

import 'key_value_store.dart';
import 'secure_storage.dart';

class DeviceIdentity {
  const DeviceIdentity({required this.deviceId, required this.deviceName});

  final String deviceId;
  final String deviceName;
  static const String platform = 'android';
}

class DeviceIdService {
  DeviceIdService(this._store, {DeviceInfoPlugin? deviceInfo, Uuid? uuid})
      : _deviceInfo = deviceInfo ?? DeviceInfoPlugin(),
        _uuid = uuid ?? const Uuid();

  final KeyValueStore _store;
  final DeviceInfoPlugin _deviceInfo;
  final Uuid _uuid;
  DeviceIdentity? _cached;

  Future<DeviceIdentity> getIdentity() async {
    if (_cached != null) return _cached!;

    var id = await _store.read(StorageKeys.deviceId);
    if (id == null || id.trim().isEmpty) {
      id = _uuid.v4();
      await _store.write(StorageKeys.deviceId, id);
    }

    var name = await _store.read(StorageKeys.deviceName);
    if (name == null || name.trim().isEmpty) {
      name = await _resolveDeviceName();
      await _store.write(StorageKeys.deviceName, name);
    }

    _cached = DeviceIdentity(deviceId: id, deviceName: name);
    return _cached!;
  }

  Future<String> _resolveDeviceName() async {
    try {
      final info = await _deviceInfo.androidInfo;
      final label = '${info.manufacturer} ${info.model}'.trim();
      return label.isEmpty ? 'Android Device' : label;
    } catch (_) {
      return 'Android Device';
    }
  }
}
