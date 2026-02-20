<?php
session_start();
// Suppress PHP error display - show friendly messages instead
error_reporting(0);
ini_set('display_errors', 0);

// Base URL function for standalone calculator
function base_url($path = '') {
    $base = 'http://' . $_SERVER['HTTP_HOST'] . '/portfolio';
    return rtrim($base, '/') . '/' . ltrim($path, '/');
}

// Scientific PHP Calculator

// Factorial helper (integer only)
function fact($n){
    if (!is_numeric($n)) return NAN;
    $n = intval($n);
    if ($n < 0) return NAN;
    $res = 1;
    for ($i = 2; $i <= $n; $i++) $res *= $i;
    return $res;
}

// Degree-aware wrappers
function sind($a){ return sin($a * M_PI / 180); }
function cosd($a){ return cos($a * M_PI / 180); }
function tand($a){ return sin($a * M_PI / 180) / cos($a * M_PI / 180); }
function asind($a){ return asin($a) * 180 / M_PI; }
function acosd($a){ return acos($a) * 180 / M_PI; }
function atand($a){ return atan($a) * 180 / M_PI; }

// Cube root helper
function root3($n){ return pow($n, 1/3); }

// Conversion functions
function convertTemperature($value, $from, $to){
    // Convert to Celsius first
    if($from === 'C') $celsius = $value;
    elseif($from === 'F') $celsius = ($value - 32) * 5/9;
    elseif($from === 'K') $celsius = $value - 273.15;
    else return '';
    
    // Convert from Celsius to target
    if($to === 'C') return $celsius;
    elseif($to === 'F') return $celsius * 9/5 + 32;
    elseif($to === 'K') return $celsius + 273.15;
    return '';
}

function convertLength($value, $from, $to){
    // Convert to meters first
    $meters = [
        'mm' => 0.001, 'cm' => 0.01, 'm' => 1, 'km' => 1000,
        'in' => 0.0254, 'ft' => 0.3048, 'yd' => 0.9144, 'mi' => 1609.34
    ];
    
    if(!isset($meters[$from]) || !isset($meters[$to])) return '';
    return ($value * $meters[$from]) / $meters[$to];
}

function convertWeight($value, $from, $to){
    // Convert to grams first
    $grams = [
        'mg' => 0.001, 'g' => 1, 'kg' => 1000,
        'oz' => 28.3495, 'lb' => 453.592, 'ton' => 1000000
    ];
    
    if(!isset($grams[$from]) || !isset($grams[$to])) return '';
    return ($value * $grams[$from]) / $grams[$to];
}

function convertVolume($value, $from, $to){
    // Convert to liters first
    $liters = [
        'ml' => 0.001, 'L' => 1, 'gal' => 3.78541, 'oz' => 0.0295735, 'cup' => 0.236588
    ];
    
    if(!isset($liters[$from]) || !isset($liters[$to])) return '';
    return ($value * $liters[$from]) / $liters[$to];
}

function convertSpeed($value, $from, $to){
    // Convert to m/s first
    $mps = [
        'mps' => 1, 'kmh' => 0.27778, 'mph' => 0.44704, 'knot' => 0.51444
    ];
    
    if(!isset($mps[$from]) || !isset($mps[$to])) return '';
    return ($value * $mps[$from]) / $mps[$to];
}

function convertArea($value, $from, $to){
    // Convert to square meters first
    $sqm = [
        'mm2' => 0.000001, 'cm2' => 0.0001, 'm2' => 1, 'km2' => 1000000,
        'in2' => 0.00064516, 'ft2' => 0.092903, 'mi2' => 2589988, 'acre' => 4046.86
    ];
    
    if(!isset($sqm[$from]) || !isset($sqm[$to])) return '';
    return ($value * $sqm[$from]) / $sqm[$to];
}

$units = [
    'temperature' => [
        'name' => 'Temperature',
        'pairs' => [
            ['C', 'Celsius'],
            ['F', 'Fahrenheit'],
            ['K', 'Kelvin']
        ]
    ],
    'length' => [
        'name' => 'Length',
        'pairs' => [
            ['mm', 'Millimeter'],
            ['cm', 'Centimeter'],
            ['m', 'Meter'],
            ['km', 'Kilometer'],
            ['in', 'Inch'],
            ['ft', 'Foot'],
            ['yd', 'Yard'],
            ['mi', 'Mile']
        ]
    ],
    'weight' => [
        'name' => 'Weight',
        'pairs' => [
            ['mg', 'Milligram'],
            ['g', 'Gram'],
            ['kg', 'Kilogram'],
            ['oz', 'Ounce'],
            ['lb', 'Pound'],
            ['ton', 'Metric Ton']
        ]
    ],
    'volume' => [
        'name' => 'Volume',
        'pairs' => [
            ['ml', 'Milliliter'],
            ['L', 'Liter'],
            ['gal', 'Gallon (US)'],
            ['oz', 'Fluid Ounce'],
            ['cup', 'Cup (US)']
        ]
    ],
    'speed' => [
        'name' => 'Speed',
        'pairs' => [
            ['mps', 'Meter/Second'],
            ['kmh', 'Kilometer/Hour'],
            ['mph', 'Mile/Hour'],
            ['knot', 'Knot']
        ]
    ],
    'area' => [
        'name' => 'Area',
        'pairs' => [
            ['mm2', 'Square Millimeter'],
            ['cm2', 'Square Centimeter'],
            ['m2', 'Square Meter'],
            ['km2', 'Square Kilometer'],
            ['in2', 'Square Inch'],
            ['ft2', 'Square Foot'],
            ['mi2', 'Square Mile'],
            ['acre', 'Acre']
        ]
    ]
];

function evaluateExpression(string $expr, string $angle = 'rad') {
    // Normalize common symbols and tokens
    $expr = str_replace(['×', '÷', '–', '—', 'π', '^'], ['*', '/', '-', '-', 'M_PI', '**'], $expr);
    // Replace percentage number% with (number/100)
    $expr = preg_replace('/(\d+(?:\.\d+)?)%/', '($1/100)', $expr);

    // Map log functions: ln -> natural log (log), log -> base-10 (log10)
    $expr = preg_replace('/\bln\(/i', '__LN__(', $expr);
    $expr = preg_replace('/\blog\(/i', 'log10(', $expr);
    $expr = str_replace('__LN__(', 'log(', $expr);

    // Replace 'e' constant (standalone) with M_E
    $expr = preg_replace('/\be\b/i', 'M_E', $expr);

    // If degrees mode, replace trig functions with degree-aware wrappers
    if (strtolower($angle) === 'deg') {
        $expr = preg_replace('/\bsin\(/i', 'sind(', $expr);
        $expr = preg_replace('/\bcos\(/i', 'cosd(', $expr);
        $expr = preg_replace('/\btan\(/i', 'tand(', $expr);
        $expr = preg_replace('/\basin\(/i', 'asind(', $expr);
        $expr = preg_replace('/\bacos\(/i', 'acosd(', $expr);
        $expr = preg_replace('/\batan\(/i', 'atand(', $expr);
    }

    // Allowlist of safe function/constant names
    $allowed = [
        'sin','cos','tan','asin','acos','atan','sqrt','log','log10','exp','abs','floor','ceil','pow','fact','root3',
        'sind','cosd','tand','asind','acosd','atand','M_PI','M_E'
    ];

    // Find all words and verify they are in the allowlist
    if (preg_match_all('/([a-zA-Z_][a-zA-Z0-9_]*)/', $expr, $m)) {
        $words = array_unique($m[1]);
        foreach ($words as $w) {
            if (!in_array($w, $allowed, true)) {
                return 'Invalid function or token: ' . $w;
            }
        }
    }

    // Prevent malicious sequences like double operators (but allow ** for power)
    // Temporarily replace ** with a placeholder to avoid false positives
    $exprCheck = str_replace('**', '__POW__', $expr);
    if (preg_match('/[+\-\*\/\%]{2,}/', preg_replace('/\s+/', '', $exprCheck))) {
        return 'Malformed expression';
    }

    // Auto-close unclosed parentheses (for user convenience with functions)
    // Do this BEFORE checking for balanced parentheses
    $openCount = substr_count($expr, '(');
    $closeCount = substr_count($expr, ')');
    if ($openCount > $closeCount) {
        $expr .= str_repeat(')', $openCount - $closeCount);
    }

    // Check for balanced parentheses
    if (substr_count($expr, '(') !== substr_count($expr, ')')) {
        return 'Incomplete expression';
    }

    // Check for empty parentheses or invalid parentheses patterns
    if (preg_match('/\(\s*\)/', $expr)) {
        return 'Incomplete expression';
    }

    // Check for operators right after opening parenthesis (except unary +/-)
    if (preg_match('/\(\s*[\*\/\%]/', $expr)) {
        return 'Incomplete expression';
    }

    // Check for incomplete expressions ending with operators or dots
    if (preg_match('/[\+\-\*\/\%\.]$/', trim($expr))) {
        return 'Incomplete expression';
    }

    // Check for invalid dot patterns (double dots, dot without numbers, operators before dot)
    if (preg_match('/\.{2,}/', $expr)) {
        return 'Incomplete expression';
    }
    if (preg_match('/[\+\-\*\/\(]\s*\./', $expr)) {
        return 'Incomplete expression';
    }

    // Evaluate safely using eval on validated input
    $result = null;
    $error_occurred = false;
    set_error_handler(function($no, $str) use (&$error_occurred) {
        $error_occurred = true;
        return true; // Suppress the error display
    });
    
    try {
        eval('$result = ' . $expr . ';');
    } catch (Throwable $e) {
        $error_occurred = true;
    }
    restore_error_handler();
    
    if ($error_occurred) {
        return 'Incomplete expression';
    }

    if ($result === null || $result === INF || $result === -INF || is_nan($result)) {
        return 'Error';
    }
    if (is_float($result)) {
        $result = rtrim(rtrim(number_format($result, 10, '.', ''), '0'), '.');
    }
    return $result;
}

$expression = $_SESSION['expression'] ?? '';
$angle = $_SESSION['angle'] ?? 'rad';
$output = $_SESSION['output'] ?? '';

// Handle clear request
if (isset($_GET['clear'])) {
    unset($_SESSION['expression']);
    unset($_SESSION['angle']);
    unset($_SESSION['output']);
    header('Location: ' . $_SERVER['PHP_SELF']);
    exit();
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $expression = $_POST['expression'] ?? '';
    $angle = $_POST['angle'] ?? 'rad';
    if ($expression !== '') {
        $output = evaluateExpression($expression, $angle);
        // Store in session for display after redirect
        $_SESSION['expression'] = $expression;
        $_SESSION['angle'] = $angle;
        $_SESSION['output'] = $output;
        unset($_POST); // Clear POST data
        // Redirect to prevent form resubmission on refresh
        header('Location: ' . $_SERVER['PHP_SELF']);
        exit();
    }
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Scientific PHP Calculator</title>
    <link rel="icon" type="image/svg+xml" href="<?= base_url('assets/images/favicon.svg') ?>">
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="calculator-wrapper">
        <div class="history-panel" id="historyPanel">
            <div class="history-header">
                <h3>History</h3>
                <button class="history-close-btn" onclick="toggleHistory()">&times;</button>
            </div>
            <div id="historyContent" class="history-content"></div>
            <div class="history-footer">
                <button type="button" class="history-btn" onclick="clearHistory()">Clear</button>
            </div>
        </div>

        <div class="conversion-panel" id="conversionPanel">
            <div class="conversion-header">
                <h3>Unit Converter</h3>
                <button class="conversion-close-btn" onclick="toggleConversion()">&times;</button>
            </div>
            <div class="conversion-content">
                <div class="category-selector" id="categorySelector">
                    <?php foreach($units as $key => $unit): ?>
                        <button type="button" class="category-btn <?php echo $key === 'temperature' ? 'active' : ''; ?>" 
                                onclick="selectConvCategory('<?php echo $key; ?>')"
                                data-category="<?php echo $key; ?>">
                            <?php echo $unit['name']; ?>
                        </button>
                    <?php endforeach; ?>
                </div>

                <form id="conversionForm" style="display:flex;flex-direction:column;gap:16px;padding:16px;">
                    <input type="hidden" name="conv_category" id="conv_category" value="temperature">

                    <div style="display:grid;gap:8px;">
                        <label style="font-size:0.9rem;color:#9aa3ad;font-weight:600;">Enter Value</label>
                        <input type="text" name="conv_value" id="conv_value" placeholder="0" 
                               style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.1);color:#e6eef7;padding:12px;border-radius:8px;font-size:1rem;font-family:inherit;transition:border-color 0.2s;">
                    </div>

                    <div style="display:grid;grid-template-columns:1fr auto 1fr;gap:12px;align-items:end;">
                        <div style="display:grid;gap:8px;">
                            <label style="font-size:0.9rem;color:#9aa3ad;font-weight:600;">From</label>
                            <select name="conv_from" id="conv_from" 
                                    style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.1);color:#e6eef7;padding:12px;border-radius:8px;font-size:1rem;font-family:inherit;transition:border-color 0.2s;">
                            </select>
                        </div>

                        <button type="button" class="swap-btn" onclick="swapConvUnits()" 
                                style="background:rgba(255,138,0,0.2);border:1px solid rgba(255,138,0,0.3);color:#ff8a00;padding:10px;border-radius:8px;cursor:pointer;font-size:1.2rem;transition:all 0.2s;height:42px;display:flex;align-items:center;justify-content:center;">⇆</button>

                        <div style="display:grid;gap:8px;">
                            <label style="font-size:0.9rem;color:#9aa3ad;font-weight:600;">To</label>
                            <select name="conv_to" id="conv_to" 
                                    style="background:rgba(255,255,255,0.02);border:1px solid rgba(255,255,255,0.1);color:#e6eef7;padding:12px;border-radius:8px;font-size:1rem;font-family:inherit;transition:border-color 0.2s;">
                            </select>
                        </div>
                    </div>
                </form>

                <div id="conversionResult" style="display:none;background:rgba(255,138,0,0.1);border:1px solid rgba(255,138,0,0.3);border-radius:8px;padding:16px;margin:16px;">
                    <div style="font-size:0.85rem;color:#9aa3ad;margin-bottom:4px;">Result:</div>
                    <div id="conversionResultValue" style="font-size:1.8rem;color:#ff8a00;font-weight:700;font-family:'Courier New',monospace;word-break:break-all;"></div>
                    <div id="conversionResultLabel" style="font-size:0.85rem;color:#9aa3ad;margin-top:8px;"></div>
                </div>
            </div>
        </div>

        <main class="calculator" id="mainCalculator" role="main" aria-label="Scientific Calculator">
        <div class="window-bar">
            <div class="window-dots">
                <span class="win-red"></span>
                <span class="win-yellow"></span>
                <span class="win-green"></span>
            </div>
            <div style="flex:1"></div>
            <div style="color:var(--muted);font-size:0.9rem">Calculator</div>
            <div style="width:12px"></div>
        </div>

        <div class="display-wrap">
            <div class="result">
                <div class="expression" id="exprDisplay"><?= htmlspecialchars($expression ?: '') ?></div>
                <div class="value" id="valueDisplay"><?= $output === '' ? '' : htmlspecialchars($output) ?></div>
            </div>
        </div>

        <form method="post" id="calcForm" autocomplete="off" onsubmit="return submitCalc()">
            <input type="hidden" name="expression" id="expression" value="<?= htmlspecialchars($expression) ?>">
            <div class="pad" role="group" aria-label="Scientific keys">
                <div class="row-span-6">
                    <button type="button" class="key small ghost" onclick="press('log10(')">log</button>
                    <button type="button" class="key small ghost" onclick="press('log(')">ln</button>
                    <button type="button" class="key small ghost" onclick="press('asin(')">asin</button>
                    <button type="button" class="key small ghost" onclick="press('acos(')">acos</button>
                    <button type="button" class="key small ghost" onclick="backspace()">⌫</button>
                    <button type="button" class="key small ghost" onclick="press('C')">C</button>
                </div>

                <button type="button" class="key small ghost" onclick="press('(')">(</button>
                <button type="button" class="key small ghost" onclick="press(')')">)</button>
                <button type="button" class="key small ghost" onclick="press('1 / ')">1/x</button>
                <button type="button" class="key small ghost" onclick="press('^2')">x²</button>
                <button type="button" class="key small ghost" onclick="press('^3')">x³</button>
                <button type="button" class="key small ghost" onclick="press('**')">xʸ</button>

                <button type="button" class="key small ghost" onclick="press('10**')">10ˣ</button>
                <button type="button" class="key small ghost" onclick="press('M_E')">e</button>
                <button type="button" class="key small ghost" onclick="press('EE')">EE</button>
                <button type="button" class="key small ghost" onclick="press('sqrt(')">√</button>
                <button type="button" class="key small ghost" onclick="press('root3(')">∛</button>
                <button type="button" class="key small ghost" onclick="press('fact(')">x!</button>

                <button type="button" class="key small ghost" onclick="press('sin(')">sin</button>
                <button type="button" class="key small ghost" onclick="press('cos(')">cos</button>
                <button type="button" class="key small ghost" onclick="press('tan(')">tan</button>
                <button type="button" class="key small ghost" onclick="press('sinh(')">sinh</button>
                <button type="button" class="key small ghost" onclick="press('cosh(')">cosh</button>
                <button type="button" class="key small ghost" onclick="press('tanh(')">tanh</button>

                <button type="button" class="key num" onclick="press('7')">7</button>
                <button type="button" class="key num" onclick="press('8')">8</button>
                <button type="button" class="key num" onclick="press('9')">9</button>
                <button type="button" class="key" onclick="press(' / ')">÷</button>
                <button type="button" class="key" onclick="press('M_PI')">π</button>
                <button type="submit" class="key op btn-equal">=</button>

                <button type="button" class="key num" onclick="press('4')">4</button>
                <button type="button" class="key num" onclick="press('5')">5</button>
                <button type="button" class="key num" onclick="press('6')">6</button>
                <button type="button" class="key" onclick="press(' * ')">×</button>
                <button type="button" class="key" onclick="press('.')">.</button>
                <button type="button" class="key" onclick="press('%')">%</button>

                <button type="button" class="key num" onclick="press('1')">1</button>
                <button type="button" class="key num" onclick="press('2')">2</button>
                <button type="button" class="key num" onclick="press('3')">3</button>
                <button type="button" class="key" onclick="press(' - ')">−</button>
                <button type="button" class="key" onclick="press(' + ')">+</button>
                <button type="button" class="key small ghost btn-rounded" onclick="clearEntry()">CE</button>

                <button type="button" class="key num" onclick="press('0')">0</button>
                <button type="button" class="key ghost key-expand" onclick="toggleHistory()">History</button>
                <button type="button" class="key ghost key-expand" onclick="toggleConversion()">Convert</button>
            </div>
        </form>

        
        </main>
    </div>

    <script src="assets/script.js"></script>2
</body>
</html>