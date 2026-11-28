// Generates small H.264 MP4 test videos for the demo data (no ffmpeg needed).
// Run from backend/:  swift database/seeders/media/make_videos.swift
import AVFoundation
import CoreGraphics
import CoreText
import Foundation

struct Clip { let file: String; let title: String; let subtitle: String; let a: (CGFloat, CGFloat, CGFloat); let b: (CGFloat, CGFloat, CGFloat) }

let clips = [
    Clip(file: "lecture-web-dev", title: "Web Development", subtitle: "Lecture 1 • Vue & Laravel", a: (0.15, 0.39, 0.92), b: (0.49, 0.23, 0.93)),
    Clip(file: "lecture-flutter", title: "Flutter Mobile", subtitle: "Lecture 2 • Widgets & State", a: (0.02, 0.53, 0.82), b: (0.09, 0.72, 0.65)),
    Clip(file: "lab-database", title: "Database Lab", subtitle: "SQL Joins & Indexes", a: (0.92, 0.35, 0.05), b: (0.86, 0.15, 0.47)),
    Clip(file: "workshop-ai", title: "AI Workshop", subtitle: "Machine Learning Basics", a: (0.49, 0.23, 0.93), b: (0.92, 0.28, 0.6)),
    Clip(file: "campus-tour", title: "Campus Tour", subtitle: "Saint Paul Institute", a: (0.09, 0.64, 0.29), b: (0.05, 0.58, 0.53)),
    Clip(file: "graduation-2026", title: "Graduation 2026", subtitle: "Congratulations, class of 2026!", a: (0.85, 0.47, 0.02), b: (0.86, 0.15, 0.15)),
]

let width = 640, height = 360, fps: Int32 = 24, seconds = 6
let outDir = URL(fileURLWithPath: CommandLine.arguments.count > 1 ? CommandLine.arguments[1] : "database/seeders/media/videos")
try FileManager.default.createDirectory(at: outDir, withIntermediateDirectories: true)

func drawText(_ ctx: CGContext, _ text: String, size: CGFloat, y: CGFloat, alpha: CGFloat) {
    let font = CTFontCreateWithName("Helvetica-Bold" as CFString, size, nil)
    let attrs: [NSAttributedString.Key: Any] = [
        NSAttributedString.Key(kCTFontAttributeName as String): font,
        NSAttributedString.Key(kCTForegroundColorAttributeName as String): CGColor(red: 1, green: 1, blue: 1, alpha: alpha),
    ]
    let line = CTLineCreateWithAttributedString(NSAttributedString(string: text, attributes: attrs))
    let w = CTLineGetTypographicBounds(line, nil, nil, nil)
    ctx.textPosition = CGPoint(x: (CGFloat(width) - CGFloat(w)) / 2, y: y)
    CTLineDraw(line, ctx)
}

for clip in clips {
    let url = outDir.appendingPathComponent("\(clip.file).mp4")
    try? FileManager.default.removeItem(at: url)
    let writer = try AVAssetWriter(outputURL: url, fileType: .mp4)
    let input = AVAssetWriterInput(mediaType: .video, outputSettings: [
        AVVideoCodecKey: AVVideoCodecType.h264,
        AVVideoWidthKey: width,
        AVVideoHeightKey: height,
        AVVideoCompressionPropertiesKey: [AVVideoAverageBitRateKey: 600_000],
    ])
    let adaptor = AVAssetWriterInputPixelBufferAdaptor(assetWriterInput: input, sourcePixelBufferAttributes: [
        kCVPixelBufferPixelFormatTypeKey as String: kCVPixelFormatType_32ARGB,
        kCVPixelBufferWidthKey as String: width,
        kCVPixelBufferHeightKey as String: height,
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
        let t = CGFloat(i) / CGFloat(frames)
        // Moving two-colour gradient background.
        let colors = [CGColor(red: clip.a.0, green: clip.a.1, blue: clip.a.2, alpha: 1), CGColor(red: clip.b.0, green: clip.b.1, blue: clip.b.2, alpha: 1)] as CFArray
        let gradient = CGGradient(colorsSpace: CGColorSpaceCreateDeviceRGB(), colors: colors, locations: [0, 1])!
        ctx.drawLinearGradient(gradient, start: CGPoint(x: 0, y: CGFloat(height) * t), end: CGPoint(x: CGFloat(width), y: CGFloat(height) * (1 - t)), options: [])
        // Floating circles.
        for k in 0..<4 {
            let phase = t * 2 * .pi + CGFloat(k)
            let r: CGFloat = 40 + CGFloat(k) * 18
            ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.12))
            ctx.fillEllipse(in: CGRect(x: CGFloat(width) * (0.15 + 0.22 * CGFloat(k)) + 30 * cos(phase) - r,
                                       y: CGFloat(height) * 0.5 + 60 * sin(phase) - r, width: r * 2, height: r * 2))
        }
        // Progress bar.
        ctx.setFillColor(CGColor(red: 1, green: 1, blue: 1, alpha: 0.85))
        ctx.fill(CGRect(x: 0, y: 0, width: CGFloat(width) * t, height: 6))
        let fade = min(1, t * 4)
        drawText(ctx, clip.title, size: 44, y: CGFloat(height) / 2 + 4, alpha: fade)
        drawText(ctx, clip.subtitle, size: 20, y: CGFloat(height) / 2 - 36, alpha: fade * 0.9)
        CVPixelBufferUnlockBaseAddress(buffer, [])
        adaptor.append(buffer, withPresentationTime: CMTime(value: CMTimeValue(i), timescale: fps))
    }
    input.markAsFinished()
    let done = DispatchSemaphore(value: 0)
    writer.finishWriting { done.signal() }
    done.wait()
    print("wrote \(url.lastPathComponent) (\(writer.status == .completed ? "ok" : "FAILED: \(String(describing: writer.error))"))")
}
