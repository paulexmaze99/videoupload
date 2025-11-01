<?php
// update_duration.php
require_once 'conn.php';

$ffprobePath = 'C:\\ffmpeg\\bin\\ffprobe.exe';
$videoDir = __DIR__ . '/uploads/';

if (!file_exists($ffprobePath)) {
    die("FFprobe not found at: $ffprobePath");
}

// Fetch videos missing duration
$result = $conn->query("SELECT id, filename FROM video WHERE (duration IS NULL OR duration = 0)");

if ($result->num_rows === 0) {
    die("✅ All videos already have duration values.\n");
}

while ($row = $result->fetch_assoc()) {
    $id = $row['id'];
    $filename = $row['filename'];
    $filePath = $videoDir . $filename;

    if (!file_exists($filePath)) {
        echo "⚠️ File missing: $filePath\n";
        continue;
    }

    $cmd = "\"$ffprobePath\" -v error -show_entries format=duration -of default=noprint_wrappers=1:nokey=1 " . escapeshellarg($filePath) . " 2>&1";
    $output = shell_exec($cmd);

    if ($output && trim($output) !== '') {
        $duration = (int)round(floatval(trim($output)));
        $stmt = $conn->prepare("UPDATE video SET duration = ? WHERE id = ?");
        $stmt->bind_param("ii", $duration, $id);
        $stmt->execute();
        echo "✅ Updated: $filename → {$duration}s\n";
    } else {
        echo "❌ Failed to get duration for $filename\n";
    }
}

echo "\n🎉 Duration update completed!\n";
?>
