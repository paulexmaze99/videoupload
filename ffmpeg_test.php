<?php
$ffmpegPath = 'C:\\ffmpeg\\bin\\ffmpeg.exe';
$ffprobePath = 'C:\\ffmpeg\\bin\\ffprobe.exe';

echo "<h3>🔍 FFmpeg & FFprobe Test</h3>";

echo "<pre>";
echo "FFmpeg Path: $ffmpegPath\n";
echo shell_exec("\"$ffmpegPath\" -version 2>&1");

echo "\n--------------------------------------\n";
echo "FFprobe Path: $ffprobePath\n";
echo shell_exec("\"$ffprobePath\" -version 2>&1");
echo "</pre>";

phpinfo();
?>
