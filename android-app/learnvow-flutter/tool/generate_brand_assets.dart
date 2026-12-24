import 'dart:io';
import 'dart:math' as math;

import 'package:image/image.dart' as img;

void _drawPages(img.Image image, {required double scale, required img.Color left, required img.Color right, required img.Color spine}) {
  final w = image.width.toDouble();
  final h = image.height.toDouble();
  final cx = w / 2;
  final cy = h / 2;
  final s = math.min(w, h) * 0.30 * scale;

  img.fillPolygon(
    image,
    vertices: [
      img.Point((cx - s * 0.10).round(), (cy - s * 0.85).round()),
      img.Point((cx - s * 1.05).round(), (cy - s * 0.52).round()),
      img.Point((cx - s * 1.05).round(), (cy + s * 0.66).round()),
      img.Point((cx - s * 0.10).round(), (cy + s * 0.96).round()),
    ],
    color: left,
  );
  img.fillPolygon(
    image,
    vertices: [
      img.Point((cx + s * 0.10).round(), (cy - s * 0.85).round()),
      img.Point((cx + s * 1.05).round(), (cy - s * 0.52).round()),
      img.Point((cx + s * 1.05).round(), (cy + s * 0.66).round()),
      img.Point((cx + s * 0.10).round(), (cy + s * 0.96).round()),
    ],
    color: right,
  );
  img.fillRect(
    image,
    x1: (cx - s * 0.05).round(),
    y1: (cy - s * 0.82).round(),
    x2: (cx + s * 0.05).round(),
    y2: (cy + s * 0.95).round(),
    color: spine,
  );
}

void main() {
  final outDir = Directory('assets/images');
  outDir.createSync(recursive: true);

  final icon = img.Image(width: 1024, height: 1024, numChannels: 4);
  img.fill(icon, color: img.ColorRgba8(15, 92, 115, 255));
  _drawPages(
    icon,
    scale: 1.0,
    left: img.ColorRgba8(255, 255, 255, 255),
    right: img.ColorRgba8(214, 242, 250, 255),
    spine: img.ColorRgba8(86, 194, 222, 255),
  );
  File('${outDir.path}/icon.png').writeAsBytesSync(img.encodePng(icon));

  final foreground = img.Image(width: 1024, height: 1024, numChannels: 4);
  _drawPages(
    foreground,
    scale: 0.68,
    left: img.ColorRgba8(255, 255, 255, 255),
    right: img.ColorRgba8(214, 242, 250, 255),
    spine: img.ColorRgba8(86, 194, 222, 255),
  );
  File('${outDir.path}/icon_foreground.png').writeAsBytesSync(img.encodePng(foreground));

  final splash = img.Image(width: 512, height: 512, numChannels: 4);
  _drawPages(
    splash,
    scale: 1.0,
    left: img.ColorRgba8(255, 255, 255, 255),
    right: img.ColorRgba8(214, 242, 250, 255),
    spine: img.ColorRgba8(86, 194, 222, 255),
  );
  File('${outDir.path}/splash_logo.png').writeAsBytesSync(img.encodePng(splash));
  stdout.writeln('Generated Quiet Daylight brand assets.');
}
