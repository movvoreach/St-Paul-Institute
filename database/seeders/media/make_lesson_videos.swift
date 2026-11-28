// Generates one slide-style teaching video per chapter listed in courses.json.
// Run from backend/:  swift database/seeders/media/make_lesson_videos.swift
// Output: database/seeders/media/lessons/<CODE>-ch<N>.mp4 (existing files are kept).
import AVFoundation
import CoreGraphics
import CoreText
import Foundation

struct Chapter: Decodable { let title: String; let points: [String] }
struct Course: Decodable { let code: String; let name: String; let palette: Int; let chapters: [Chapter] }

let base = URL(fileURLWithPath: "database/seeders/media")
let courses = try JSONDecoder().decode([Course].self, from: Data(contentsOf: base.appendingPathComponent("courses.json")))
let outDir = base.appendingPathComponent("lessons")
try FileManager.default.createDirectory(at: outDir, withIntermediateDirectories: true)

let palettes: [((CGFloat, CGFloat, CGFloat), (CGFloat, CGFloat, CGFloat))] = [
    ((0.15, 0.39, 0.92), (0.49, 0.23, 0.93)), ((0.09, 0.64, 0.29), (0.05, 0.58, 0.53)), ((0.92, 0.35, 0.05), (0.86, 0.15, 0.47)),
    ((0.49, 0.23, 0.93), (0.93, 0.28, 0.6)), ((0.03, 0.57, 0.7), (0.15, 0.39, 0.92)), ((0.85, 0.47, 0.02), (0.86, 0.15, 0.15)),
    ((0.06, 0.46, 0.43), (0.4, 0.64, 0.05)), ((0.31, 0.27, 0.9), (0.05, 0.65, 0.91)),
]

let width = 640, height = 360, fps: Int32 = 24, seconds = 10

func text(_ ctx: CGContext, _ s: String, size: CGFloat, x: CGFloat, y: CGFloat, alpha: CGFloat = 1, bold: Bool = true, center: Bool = false) {
    let font = CTFontCreateWithName((bold ? "Helvetica-Bold" : "Helvetica") as CFString, size, nil)
    let attrs: [NSAttributedString.Key: Any] = [
        NSAttributedString.Key(kCTFontAttributeName as String): font,
        NSAttributedString.Key(kCTForegroundColorAttributeName as String): CGColor(red: 1, green: 1, blue: 1, alpha: alpha),
    ]
    let line = CTLineCreateWithAttributedString(NSAttributedString(string: s, attributes: attrs))
    let w = CGFloat(CTLineGetTypographicBounds(line, nil, nil, nil))
    ctx.textPosition = CGPoint(x: center ? (CGFloat(width) - w) / 2 : x, y: y)
    CTLineDraw(line, ctx)
}

for course in courses {
    let (a, b) = palettes[course.palette % palettes.count]
    for (index, chapter) in course.chapters.enumerated() {
        let url = outDir.appendingPathComponent("\(course.code)-ch\(index + 1).mp4")
        if FileManager.default.fileExists(atPath: url.path) { continue }
        let writer = try AVAssetWriter(outputURL: url, fileType: .mp4)
        let input = AVAssetWriterInput(mediaType: .video, outputSettings: [
            AVVideoCodecKey: AVVideoCodecType.h264, AVVideoWidthKey: width, AVVideoHeightKey: height,
            AVVideoCompressionPropertiesKey: [AVVideoAverageBitRateKey: 380_000],
        ])
        let adaptor = AVAssetWriterInputPixelBufferAdaptor(assetWriterInput: input, sourcePixelBufferAttributes: [
            kCVPixelBufferPixelFormatTypeKey as String: kCVPixelFormatType_32ARGB,
            kCVPixelBufferWidthKey as String: width, kCVPixelBufferHeightKey as String: height,
        ])
        writer.add(input)
        writer.startWriting()
        writer.startSession(atSourceTime: .zero)

        let frames = Int(fps) * seconds
        for i in 0..<frames {
            while !input.isReadyForMoreMediaData { usleep(1000) }
            var pb: CVPixelBuffer?
            CVPixelBufferPoolCreatePixelBuffer(nil, adaptor.pixelBufferPool!, &pb)
            guard let buffer = pb else { continue }
            CVPixelBufferLockBaseAddress(buffer, [])
            let ctx = CGContext(data: CVPixelBufferGetBaseAddress(buffer), width: width, height: height, bitsPerComponent: 8,
                                bytesPerRow: CVPixelBufferGetBytesPerRow(buffer), space: CGColorSpaceCreateDeviceRGB(),
                                bitmapInfo: CGImageAlphaInfo.noneSkipFirst.rawValue)!
            let t = CGFloat(i) / CGFloat(fps) // seconds
            let colors = [CGColor(red: a.0, green: a.1, blue: a.2, alpha: 1), CGColor(red: b.0, green: b.1, blue: b.2, alpha: 1)] as CFArray
            ctx.drawLinearGradient(CGGradient(colorsSpace: CGColorSpaceCreateDeviceRGB(), colors: colors, locations: [0, 1])!,
                                   start: .zero, end: CGPoint(x: CGFloat(width), y: CGFloat(height)), options: [])
            // Decorative circle that slowly drifts.
            ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.08))
            ctx.fillEllipse(in: CGRect(x: 470 + 20 * sin(t), y: 170 + 15 * cos(t), width: 260, height: 260))

            // Header: course code + chapter.
            ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.18))
            ctx.fill(CGRect(x: 0, y: CGFloat(height) - 44, width: CGFloat(width), height: 44))
            text(ctx, "\(course.code)  •  \(course.name)", size: 15, x: 20, y: CGFloat(height) - 28)
            text(ctx, "Chapter \(index + 1)", size: 13, x: CGFloat(width) - 100, y: CGFloat(height) - 28, alpha: 0.9, bold: false)

            if t < 2.2 {
                // Title card.
                let fade = min(1, t / 0.6)
                text(ctx, chapter.title, size: 36, x: 0, y: 190, alpha: fade, center: true)
                text(ctx, "Video lesson", size: 17, x: 0, y: 155, alpha: fade * 0.85, bold: false, center: true)
            } else {
                text(ctx, chapter.title, size: 26, x: 36, y: 262)
                for (k, point) in chapter.points.enumerated() {
                    let appear = 2.6 + Double(k) * 2.2
                    guard Double(t) >= appear else { continue }
                    let alpha = CGFloat(min(1, (Double(t) - appear) / 0.5))
                    let y = CGFloat(205 - k * 50)
                    ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.95 * alpha))
                    ctx.fillEllipse(in: CGRect(x: 40, y: y - 4, width: 22, height: 22))
                    ctx.setStrokeColor(CGColor(red: a.0, green: a.1, blue: a.2, alpha: alpha))
                    ctx.setLineWidth(3)
                    ctx.move(to: CGPoint(x: 45, y: y + 7)); ctx.addLine(to: CGPoint(x: 50, y: y + 2)); ctx.addLine(to: CGPoint(x: 58, y: y + 12))
                    ctx.strokePath()
                    text(ctx, point, size: 21, x: 76 - (1 - alpha) * 20, y: y, alpha: alpha, bold: false)
                }
            }
            // Footer + progress bar.
            text(ctx, "Saint Paul Institute", size: 12, x: 20, y: 16, alpha: 0.85, bold: false)
            ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.25))
            ctx.fill(CGRect(x: 0, y: 0, width: CGFloat(width), height: 5))
            ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.95))
            ctx.fill(CGRect(x: 0, y: 0, width: CGFloat(width) * t / CGFloat(seconds), height: 5))

            CVPixelBufferUnlockBaseAddress(buffer, [])
            adaptor.append(buffer, withPresentationTime: CMTime(value: CMTimeValue(i), timescale: fps))
        }
        input.markAsFinished()
        let done = DispatchSemaphore(value: 0)
        writer.finishWriting { done.signal() }
        done.wait()
        print("\(writer.status == .completed ? "wrote" : "FAILED") \(url.lastPathComponent)")
    }
}
