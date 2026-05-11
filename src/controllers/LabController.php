<?php
declare(strict_types=1);

/**
 * Lab Controller - 5 interactive security labs
 * All analysis is pure PHP, no shell commands.
 * @package CyberShield\Controllers
 */
class LabController
{
    private Lab $labModel;
    private Module $moduleModel;
    private Progress $progressModel;

    public function __construct()
    {
        $this->labModel = new Lab();
        $this->moduleModel = new Module();
        $this->progressModel = new Progress();
    }

    /** Show lab interface */
    public function show(string $slug): void
    {
        Auth::check();
        $module = $this->moduleModel->findBySlug($slug);
        if (!$module || empty($module['lab_type']) || $module['lab_type'] === 'none') {
            Auth::setFlash('error', 'No lab available for this module.');
            header('Location: ' . APP_URL . '/modules');
            exit;
        }

        $userId = Auth::userId();
        $progress = $this->progressModel->get($userId, (int) $module['id']);
        $submissions = $this->labModel->getUserSubmissions($userId, (int) $module['id']);
        $csrfToken = Auth::csrfToken();

        $viewFile = match ($module['lab_type']) {
            'log_analyzer' => 'log_analyzer.php',
            'phishing_detector' => 'phishing_detector.php',
            'url_checker' => 'url_checker.php',
            'exif_extractor' => 'exif_extractor.php',
            'crypto_tool' => 'crypto_tool.php',
            default => null,
        };

        if (!$viewFile) {
            Auth::setFlash('error', 'Unknown lab type.');
            header('Location: ' . APP_URL . '/modules');
            exit;
        }

        $pageTitle = $module['title'] . ' - Lab';
        require APP_ROOT . '/src/views/lab/' . $viewFile;
    }

    /** Submit lab (AJAX) */
    public function submit(string $slug): void
    {
        Auth::check();
        header('Content-Type: application/json');

        if (!Auth::validateCsrfToken($_POST['csrf_token'] ?? null)) {
            echo json_encode(['success' => false, 'message' => 'Invalid security token']);
            exit;
        }

        $module = $this->moduleModel->findBySlug($slug);
        if (!$module) {
            echo json_encode(['success' => false, 'message' => 'Module not found']);
            exit;
        }

        $result = match ($module['lab_type']) {
            'log_analyzer' => $this->analyzeLog(),
            'phishing_detector' => $this->analyzePhishing(),
            'url_checker' => $this->checkUrl(),
            'exif_extractor' => $this->extractExif(),
            'crypto_tool' => $this->cryptoTool(),
            default => ['success' => false, 'message' => 'Unknown lab type'],
        };

        if ($result['success'] ?? false) {
            $userId = Auth::userId();
            $moduleId = (int) $module['id'];
            $score = (int) ($result['score'] ?? 50);
            $inputSummary = substr(($result['input_summary'] ?? ''), 0, 500);

            $this->labModel->recordSubmission(
                $userId, $moduleId, $module['lab_type'],
                $inputSummary, json_encode($result['data'] ?? []), $score
            );

            if ($score > 0) {
                $this->progressModel->markLabCompleted($userId, $moduleId);
                $this->progressModel->checkBadges($userId);
            }
        }

        echo json_encode($result);
        exit;
    }

    // ─── LAB 1: Log Analyzer ────────────────────────────────────────

    private function analyzeLog(): array
    {
        if (!isset($_FILES['log_file'])) {
            return ['success' => false, 'message' => 'No file uploaded'];
        }

        $validation = FileHandler::validate($_FILES['log_file'], 'log', MAX_LOG_SIZE);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['error']];
        }

        $content = FileHandler::readContents($validation['tmp_name'], MAX_LOG_SIZE);
        if ($content === false) {
            return ['success' => false, 'message' => 'Could not read file'];
        }

        $lines = explode("\n", trim($content));
        $totalLines = count($lines);
        $statusSummary = [];
        $ipRequests = [];
        $ipTimestamps = [];
        $ipStatus = [];
        $suspiciousEntries = [];
        $suspiciousIps = [];
        $flags = [];
        $errorCount5xx = 0;

        $suspiciousPaths = ['/etc/passwd', '/wp-admin', '/../', '/phpmyadmin', '/.env', '/config', '/backup', '/shell', '/cmd'];
        $logPattern = '/^(\S+)\s+\S+\s+\S+\s+\[([^\]]+)\]\s+"(\S+)\s+(\S+)\s+\S+"\s+(\d{3})\s+(\d+)/';

        foreach ($lines as $lineNum => $line) {
            if (empty(trim($line))) continue;

            if (!preg_match($logPattern, $line, $matches)) continue;

            $ip = $matches[1];
            $timestamp = $matches[2];
            $method = $matches[3];
            $uri = $matches[4];
            $status = $matches[5];
            $bytes = $matches[6];

            // Track status codes
            $statusSummary[$status] = ($statusSummary[$status] ?? 0) + 1;

            // Track IPs
            $ipRequests[$ip] = ($ipRequests[$ip] ?? 0) + 1;
            $ipTimestamps[$ip][] = $timestamp;
            $ipStatus[$ip][] = $status;

            // Count 5xx errors
            if (str_starts_with($status, '5')) {
                $errorCount5xx++;
            }

            // Check suspicious paths
            foreach ($suspiciousPaths as $sp) {
                if (stripos($uri, $sp) !== false) {
                    $suspiciousEntries[] = [
                        'line' => $lineNum + 1,
                        'content' => substr($line, 0, 200),
                        'reason' => "Suspicious path: {$sp}",
                    ];
                    if (!in_array($ip, $suspiciousIps)) $suspiciousIps[] = $ip;
                    break;
                }
            }

            // Check unusual methods
            if (in_array($method, ['PUT', 'DELETE', 'TRACE', 'OPTIONS']) && !str_contains($uri, '/api')) {
                $suspiciousEntries[] = [
                    'line' => $lineNum + 1,
                    'content' => substr($line, 0, 200),
                    'reason' => "Unusual HTTP method: {$method}",
                ];
            }
        }

        // Detect brute force (5+ consecutive 401s)
        foreach ($ipStatus as $ip => $statuses) {
            $consecutive401 = 0;
            foreach ($statuses as $s) {
                if ($s === '401') {
                    $consecutive401++;
                    if ($consecutive401 >= 5) {
                        $flags[] = ['type' => 'critical', 'message' => "Brute force detected from IP: {$ip} ({$consecutive401} consecutive 401 responses)"];
                        if (!in_array($ip, $suspiciousIps)) $suspiciousIps[] = $ip;
                        break;
                    }
                } else {
                    $consecutive401 = 0;
                }
            }
        }

        // Detect directory scanning (10+ different paths from same IP)
        foreach ($ipRequests as $ip => $count) {
            if ($count >= 10) {
                $flags[] = ['type' => 'warning', 'message' => "Possible scan from IP: {$ip} ({$count} requests)"];
                if (!in_array($ip, $suspiciousIps)) $suspiciousIps[] = $ip;
            }
        }

        // Error spike
        if ($errorCount5xx > 20) {
            $flags[] = ['type' => 'critical', 'message' => "Error spike: {$errorCount5xx} HTTP 5xx errors detected"];
        }

        if (empty($flags) && empty($suspiciousEntries)) {
            $flags[] = ['type' => 'info', 'message' => 'No significant threats detected in this log file.'];
        }

        $score = min(100, count($suspiciousEntries) * 10 + count($flags) * 15);

        return [
            'success' => true,
            'score' => max($score, 50),
            'input_summary' => "Log file: {$totalLines} lines analyzed",
            'data' => [
                'total_lines' => $totalLines,
                'suspicious_ips' => $suspiciousIps,
                'flags' => $flags,
                'status_summary' => $statusSummary,
                'suspicious_entries' => array_slice($suspiciousEntries, 0, 50),
            ],
        ];
    }

    // ─── LAB 2: Phishing Detector ───────────────────────────────────

    private function analyzePhishing(): array
    {
        $emailText = Sanitizer::post('email_text');
        if (empty($emailText)) {
            return ['success' => false, 'message' => 'Please paste email content to analyze'];
        }

        $flags = [];
        $textLower = strtolower($emailText);

        // Urgency keywords
        $urgencyWords = ['urgent', 'immediate action', 'account suspended', 'verify now', 'click immediately', 'limited time', 'your account will be', 'confirm your identity', 'unusual activity detected'];
        foreach ($urgencyWords as $word) {
            if (str_contains($textLower, $word)) {
                $pos = stripos($emailText, $word);
                $excerpt = substr($emailText, max(0, $pos - 20), strlen($word) + 40);
                $flags[] = ['type' => 'urgency', 'description' => "Urgency keyword: \"{$word}\"", 'excerpt' => $excerpt];
            }
        }

        // Generic greetings
        $greetings = ['dear customer', 'dear user', 'dear account holder', 'dear valued customer', 'dear member'];
        foreach ($greetings as $g) {
            if (str_contains($textLower, $g)) {
                $flags[] = ['type' => 'greeting', 'description' => "Generic greeting detected: \"{$g}\"", 'excerpt' => $g];
            }
        }

        // Credential requests
        $credRequests = ['enter your password', 'provide your pin', 'click here to verify your account', 'confirm your password', 'update your payment', 'verify your identity'];
        foreach ($credRequests as $cr) {
            if (str_contains($textLower, $cr)) {
                $flags[] = ['type' => 'credential_request', 'description' => "Credential request: \"{$cr}\"", 'excerpt' => $cr];
            }
        }

        // Suspicious domains
        $misspelled = ['paypa1', 'g00gle', 'amaz0n', 'mircosoft', 'faceb00k', 'netfl1x', 'app1e'];
        foreach ($misspelled as $ms) {
            if (str_contains($textLower, $ms)) {
                $flags[] = ['type' => 'suspicious_domain', 'description' => "Misspelled brand: \"{$ms}\"", 'excerpt' => $ms];
            }
        }

        // URLs with IPs
        if (preg_match_all('/https?:\/\/\d{1,3}\.\d{1,3}\.\d{1,3}\.\d{1,3}/', $emailText, $urlMatches)) {
            foreach ($urlMatches[0] as $url) {
                $flags[] = ['type' => 'suspicious_url', 'description' => 'URL contains IP address instead of domain', 'excerpt' => $url];
            }
        }

        // Threat language
        $threats = ['your account will be closed', 'failure to verify', 'legal action', 'suspended', 'terminated', 'unauthorized access'];
        foreach ($threats as $t) {
            if (str_contains($textLower, $t)) {
                $flags[] = ['type' => 'threat', 'description' => "Threat language: \"{$t}\"", 'excerpt' => $t];
            }
        }

        $score = min(100, count($flags) * 15);
        $riskLevel = match (true) {
            $score >= 75 => 'Critical',
            $score >= 50 => 'High',
            $score >= 25 => 'Medium',
            default => 'Low',
        };

        return [
            'success' => true,
            'score' => max($score, 50),
            'input_summary' => 'Email analysis: ' . strlen($emailText) . ' chars',
            'data' => [
                'score' => $score,
                'risk_level' => $riskLevel,
                'flags' => $flags,
                'total_flags' => count($flags),
            ],
        ];
    }

    // ─── LAB 3: URL Safety Checker ──────────────────────────────────

    private function checkUrl(): array
    {
        $url = Sanitizer::post('url');
        if (empty($url)) {
            return ['success' => false, 'message' => 'Please enter a URL to check'];
        }

        $checks = [];
        $parsed = parse_url($url);

        // HTTPS check
        $scheme = $parsed['scheme'] ?? 'http';
        $checks[] = [
            'name' => 'HTTPS Protocol',
            'passed' => strtolower($scheme) === 'https',
            'detail' => strtolower($scheme) === 'https' ? 'Uses secure HTTPS' : 'Uses insecure HTTP - data transmitted in cleartext',
        ];

        $host = $parsed['host'] ?? '';

        // IP address check
        $isIp = (bool) filter_var($host, FILTER_VALIDATE_IP);
        $checks[] = [
            'name' => 'Domain Name',
            'passed' => !$isIp,
            'detail' => $isIp ? 'Uses IP address instead of domain - common in phishing' : 'Uses proper domain name',
        ];

        // Suspicious TLDs
        $suspiciousTlds = ['.xyz', '.tk', '.ml', '.ga', '.cf', '.gq', '.top', '.club'];
        $tld = '.' . (pathinfo($host, PATHINFO_EXTENSION) ?: '');
        $hasSusTld = false;
        foreach ($suspiciousTlds as $st) {
            if (str_ends_with(strtolower($host), $st)) {
                $hasSusTld = true;
                break;
            }
        }
        $checks[] = [
            'name' => 'TLD Safety',
            'passed' => !$hasSusTld,
            'detail' => $hasSusTld ? 'Suspicious TLD often used in phishing campaigns' : 'TLD appears legitimate',
        ];

        // Subdomain count
        $parts = explode('.', $host);
        $excessiveSubdomains = count($parts) > 4;
        $checks[] = [
            'name' => 'Subdomain Count',
            'passed' => !$excessiveSubdomains,
            'detail' => $excessiveSubdomains ? 'Excessive subdomains (' . count($parts) . ' levels) - possible obfuscation' : 'Normal subdomain structure',
        ];

        // Hyphens in domain
        $hasHyphens = substr_count($host, '-') > 1;
        $checks[] = [
            'name' => 'Domain Hyphens',
            'passed' => !$hasHyphens,
            'detail' => $hasHyphens ? 'Multiple hyphens in domain - common typosquatting indicator' : 'No excessive hyphens',
        ];

        // URL length
        $tooLong = strlen($url) > 200;
        $checks[] = [
            'name' => 'URL Length',
            'passed' => !$tooLong,
            'detail' => $tooLong ? 'Extremely long URL (' . strlen($url) . ' chars) - possible obfuscation' : 'Reasonable URL length',
        ];

        // Suspicious path keywords
        $suspiciousKeywords = ['/verify', '/confirm', '/update-account', '/suspended', '/secure-login', '/webscr'];
        $path = $parsed['path'] ?? '';
        $hasSusPath = false;
        foreach ($suspiciousKeywords as $kw) {
            if (stripos($path, $kw) !== false) {
                $hasSusPath = true;
                break;
            }
        }
        $checks[] = [
            'name' => 'Path Keywords',
            'passed' => !$hasSusPath,
            'detail' => $hasSusPath ? 'Suspicious keywords found in URL path' : 'No suspicious path keywords',
        ];

        // Open redirect params
        $query = $parsed['query'] ?? '';
        $hasRedirect = (bool) preg_match('/(?:redirect|url|goto|next|return)=/i', $query);
        $checks[] = [
            'name' => 'Open Redirect',
            'passed' => !$hasRedirect,
            'detail' => $hasRedirect ? 'Contains redirect parameters - possible open redirect vulnerability' : 'No redirect parameters detected',
        ];

        // Misspelled domains
        $popularDomains = ['paypal', 'google', 'amazon', 'microsoft', 'apple', 'facebook', 'netflix'];
        $domainName = strtolower(explode('.', $host)[0] ?? '');
        $hasMisspell = false;
        foreach ($popularDomains as $pd) {
            if ($domainName !== $pd && levenshtein($domainName, $pd) <= 2 && levenshtein($domainName, $pd) > 0) {
                $hasMisspell = true;
                $checks[] = [
                    'name' => 'Domain Similarity',
                    'passed' => false,
                    'detail' => "Domain \"{$domainName}\" is suspiciously similar to \"{$pd}\" (typosquatting)",
                ];
                break;
            }
        }
        if (!$hasMisspell) {
            $checks[] = ['name' => 'Domain Similarity', 'passed' => true, 'detail' => 'No typosquatting detected'];
        }

        $failedChecks = count(array_filter($checks, fn($c) => !$c['passed']));
        $totalChecks = count($checks);
        $safetyScore = (int) round((($totalChecks - $failedChecks) / $totalChecks) * 100);

        return [
            'success' => true,
            'score' => max(50, 100 - $failedChecks * 15),
            'input_summary' => "URL: {$url}",
            'data' => [
                'url' => $url,
                'score' => $safetyScore,
                'safe' => $failedChecks <= 1,
                'checks' => $checks,
            ],
        ];
    }

    // ─── LAB 4: EXIF Metadata Extractor ─────────────────────────────

    private function extractExif(): array
    {
        if (!isset($_FILES['image_file'])) {
            return ['success' => false, 'message' => 'No image uploaded'];
        }

        $validation = FileHandler::validate($_FILES['image_file'], 'image', MAX_IMAGE_SIZE);
        if (!$validation['valid']) {
            return ['success' => false, 'message' => $validation['error']];
        }

        if (!function_exists('exif_read_data')) {
            return ['success' => false, 'message' => 'EXIF extension not available'];
        }

        $exifData = @exif_read_data($validation['tmp_name'], 'ANY_TAG', true);
        if ($exifData === false) {
            return [
                'success' => true,
                'score' => 50,
                'input_summary' => 'Image: ' . $_FILES['image_file']['name'],
                'data' => [
                    'metadata' => [],
                    'commentary' => ['No EXIF data found. The image may have been stripped of metadata or saved in a format that doesn\'t support EXIF.'],
                    'gps' => null,
                ],
            ];
        }

        $extracted = [];
        $commentary = [];

        // Camera/device info
        $make = $exifData['IFD0']['Make'] ?? $exifData['EXIF']['Make'] ?? null;
        $model = $exifData['IFD0']['Model'] ?? $exifData['EXIF']['Model'] ?? null;
        $software = $exifData['IFD0']['Software'] ?? null;
        $dateTime = $exifData['IFD0']['DateTime'] ?? null;
        $dateOriginal = $exifData['EXIF']['DateTimeOriginal'] ?? null;
        $exposure = $exifData['EXIF']['ExposureTime'] ?? null;
        $fNumber = $exifData['EXIF']['FNumber'] ?? null;
        $iso = $exifData['EXIF']['ISOSpeedRatings'] ?? null;
        $flash = $exifData['EXIF']['Flash'] ?? null;
        $width = $exifData['EXIF']['ExifImageWidth'] ?? $exifData['COMPUTED']['Width'] ?? null;
        $height = $exifData['EXIF']['ExifImageLength'] ?? $exifData['COMPUTED']['Height'] ?? null;

        if ($make) $extracted['Make'] = $make;
        if ($model) $extracted['Model'] = $model;
        if ($software) $extracted['Software'] = $software;
        if ($dateTime) $extracted['DateTime'] = $dateTime;
        if ($dateOriginal) $extracted['DateTimeOriginal'] = $dateOriginal;
        if ($exposure) $extracted['ExposureTime'] = $exposure;
        if ($fNumber) $extracted['FNumber'] = $fNumber;
        if ($iso) $extracted['ISOSpeedRatings'] = $iso;
        if ($flash !== null) $extracted['Flash'] = $flash;
        if ($width) $extracted['ImageWidth'] = $width;
        if ($height) $extracted['ImageHeight'] = $height;

        // GPS data
        $gps = null;
        if (isset($exifData['GPS']['GPSLatitude']) && isset($exifData['GPS']['GPSLongitude'])) {
            $lat = $this->gpsToDecimal($exifData['GPS']['GPSLatitude'], $exifData['GPS']['GPSLatitudeRef'] ?? 'N');
            $lng = $this->gpsToDecimal($exifData['GPS']['GPSLongitude'], $exifData['GPS']['GPSLongitudeRef'] ?? 'E');
            $gps = ['latitude' => $lat, 'longitude' => $lng];
            if (isset($exifData['GPS']['GPSAltitude'])) {
                $gps['altitude'] = $exifData['GPS']['GPSAltitude'];
            }
            $extracted['GPSLatitude'] = $lat;
            $extracted['GPSLongitude'] = $lng;
            $commentary[] = "⚠️ This image contains embedded GPS coordinates ({$lat}, {$lng}). In a forensic investigation, this could reveal the photographer's location.";
        }

        if ($make || $model) {
            $device = trim(($make ?? '') . ' ' . ($model ?? ''));
            $commentary[] = "📱 Device fingerprint identified: {$device}. This information can be used to attribute image ownership.";
        }

        if ($software) {
            $commentary[] = "🖥️ Image was processed with {$software}. Software metadata can reveal editing history.";
        }

        if ($dateOriginal) {
            $commentary[] = "📅 Original capture date: {$dateOriginal}. Timestamp analysis is crucial in forensic timeline reconstruction.";
        }

        if (empty($commentary)) {
            $commentary[] = "Limited metadata found. The image may have been processed to remove identifying information.";
        }

        return [
            'success' => true,
            'score' => 75,
            'input_summary' => 'Image: ' . $_FILES['image_file']['name'],
            'data' => [
                'metadata' => $extracted,
                'commentary' => $commentary,
                'gps' => $gps,
            ],
        ];
    }

    /** Convert GPS DMS to decimal degrees */
    private function gpsToDecimal(array $dms, string $ref): float
    {
        $degrees = $this->evalFraction($dms[0] ?? '0');
        $minutes = $this->evalFraction($dms[1] ?? '0');
        $seconds = $this->evalFraction($dms[2] ?? '0');
        $decimal = $degrees + ($minutes / 60) + ($seconds / 3600);
        if ($ref === 'S' || $ref === 'W') {
            $decimal *= -1;
        }
        return round($decimal, 6);
    }

    /** Evaluate a fraction string like "35/1" */
    private function evalFraction(string $fraction): float
    {
        $parts = explode('/', $fraction);
        if (count($parts) === 2 && (float) $parts[1] !== 0.0) {
            return (float) $parts[0] / (float) $parts[1];
        }
        return (float) $parts[0];
    }

    // ─── LAB 5: Cryptography Tool ───────────────────────────────────

    private function cryptoTool(): array
    {
        $input = Sanitizer::post('input_text');
        $operation = Sanitizer::post('operation');

        if (empty($input)) {
            return ['success' => false, 'message' => 'Please enter text to process'];
        }

        $validOps = ['base64_encode', 'base64_decode', 'md5', 'sha1', 'sha256', 'sha512', 'bcrypt'];
        if (!in_array($operation, $validOps, true)) {
            return ['success' => false, 'message' => 'Invalid operation selected'];
        }

        [$output, $note] = match ($operation) {
            'base64_encode' => [
                base64_encode($input),
                'Base64 is an encoding scheme, NOT encryption. It is easily reversible and should never be used for security purposes. It is commonly used for transmitting binary data over text-based protocols.'
            ],
            'base64_decode' => [
                base64_decode($input, true) !== false ? base64_decode($input) : 'ERROR: Invalid Base64 input',
                'Base64 decoding reverses the encoding process. If the input is not valid Base64, the operation will fail.'
            ],
            'md5' => [
                md5($input),
                '⚠️ MD5 is DEPRECATED for security purposes. It produces a 128-bit hash and is vulnerable to collision attacks. Never use MD5 for password hashing or data integrity in security-critical applications.'
            ],
            'sha1' => [
                sha1($input),
                '⚠️ SHA-1 is DEPRECATED for security. Google demonstrated a practical collision attack (SHAttered) in 2017. Use SHA-256 or SHA-3 instead.'
            ],
            'sha256' => [
                hash('sha256', $input),
                'SHA-256 is part of the SHA-2 family and produces a 256-bit hash. It is currently considered secure for most applications including digital signatures and data integrity verification.'
            ],
            'sha512' => [
                hash('sha512', $input),
                'SHA-512 produces a 512-bit hash. It offers a larger hash size than SHA-256 and is suitable for high-security applications. The larger output makes brute-force attacks significantly harder.'
            ],
            'bcrypt' => [
                password_hash($input, PASSWORD_BCRYPT, ['cost' => 12]),
                'bcrypt is specifically designed for password hashing. It includes a salt automatically and uses a configurable cost factor (here: 12) to make brute-force attacks computationally expensive. Each hash is unique even for the same input.'
            ],
        };

        return [
            'success' => true,
            'score' => 75,
            'input_summary' => "Crypto: {$operation} on " . strlen($input) . ' chars',
            'data' => [
                'input' => $input,
                'operation' => $operation,
                'output' => $output,
                'length' => strlen((string) $output),
                'educational_note' => $note,
            ],
        ];
    }
}
