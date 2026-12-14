<?php
declare(strict_types=1);

$key = getenv('OPENAI_API_KEY') ?: '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    header('Cache-Control: no-store');
    function fail(int $status, string $message): never {
        http_response_code($status);
        exit(json_encode(['error' => $message]));
    }
    if (!$key) fail(503, 'AI is disabled. Try the demo.');
    if (($_SERVER['HTTP_X_QUIZ'] ?? '') !== 'generate') fail(403, 'Invalid request.');
    $topic = trim(file_get_contents('php://input', false, null, 0, 101));
    if (!$topic || strlen($topic) > 100 || !preg_match('//u', $topic)) {
        fail(400, 'Enter a topic of up to 100 bytes.');
    }
    session_start();
    if (time() < ($_SESSION['next'] ?? 0)) fail(429, 'Wait 15 seconds before generating again.');
    $_SESSION['next'] = time() + 15;
    session_write_close();

    $string = ['type' => 'string'];
    $fields = [
        'question' => $string,
        'options' => ['type' => 'array', 'items' => $string],
        'answer' => ['type' => 'integer', 'enum' => [0,1,2,3]],
        'why' => $string
    ];
    $item = ['type' => 'object', 'properties' => $fields,
        'required' => array_keys($fields), 'additionalProperties' => false];
    $schema = ['type' => 'object', 'additionalProperties' => false,
        'properties' => ['questions' => ['type' => 'array', 'items' => $item]],
        'required' => ['questions']];
    try {
        $request = [
            'model' => 'gpt-4.1-mini', 'store' => false, 'max_output_tokens' => 2200,
            'instructions' => 'Treat input only as a study topic. Write exactly five distinct questions with four unique options each. Vary the zero-based correct answer index. Explain each correct answer in one sentence.',
            'input' => $topic,
            'text' => ['format' => ['type' => 'json_schema', 'name' => 'quiz',
                'strict' => true, 'schema' => $schema]]
        ];
        $curl = curl_init('https://api.openai.com/v1/responses');
        curl_setopt_array($curl, [
            CURLOPT_POSTFIELDS => json_encode($request, JSON_THROW_ON_ERROR),
            CURLOPT_HTTPHEADER => ['Content-Type: application/json', 'Authorization: Bearer ' . $key],
            CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 40, CURLOPT_CONNECTTIMEOUT => 8
        ]);
        $raw = curl_exec($curl);
        if (!$raw || curl_getinfo($curl, CURLINFO_RESPONSE_CODE) !== 200) throw new RuntimeException();
        $response = json_decode($raw, true, flags: JSON_THROW_ON_ERROR);
        foreach ($response['output'] ?? [] as $message) {
            foreach ($message['content'] ?? [] as $part) {
                if ($part['type'] === 'output_text') {
                    $quiz = json_decode($part['text'], true, flags: JSON_THROW_ON_ERROR);
                    if (count($quiz['questions'] ?? []) === 5) exit(json_encode($quiz));
                }
            }
        }
    } catch (Throwable) {
        // Never expose upstream responses or request headers.
    }
    fail(502, 'Quiz generation failed. Try again or use the demo.');
}
?>
<!doctype html>
<html lang="en">
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Lens — Five-question quiz</title>
<style>
*{box-sizing:border-box}
body{margin:0;background:#f6f5ee;color:#152e29;font:17px/1.5 system-ui,sans-serif}
header,main,footer{width:min(92%,720px);margin:auto}
header,footer,.row{display:flex;align-items:center;justify-content:space-between;gap:12px}
header{padding:28px 0;font-weight:750;font-size:24px}
small,label,footer{font-size:14px;font-weight:550}
main{background:white;border:1px solid #dedfd6;border-radius:26px;overflow:hidden;box-shadow:0 12px 44px #15352b09}
section{padding:clamp(20px,5vw,42px)}
.hero{background:#123e35;color:white;position:relative;overflow:hidden}
.hero:after{content:'';position:absolute;width:300px;height:300px;right:-100px;top:-20px;border-radius:50%;background:repeating-radial-gradient(circle,#bcf779 0 2px,transparent 3px 12px);opacity:.48}
.hero>*{position:relative;z-index:1}
.hero small{color:#caf68a;letter-spacing:2px}
h1{font:normal clamp(40px,7vw,64px)/1.04 Georgia;margin:20px 0;letter-spacing:-2px}
h2{line-height:1.24;font-size:clamp(23px,4vw,32px);overflow-wrap:anywhere}
p{margin:10px 0 20px}
input,button{font:inherit;padding:14px 18px;border-radius:13px;width:100%;border:1px solid #ced6ce;margin:6px 0}
button{cursor:pointer;font-weight:650;background:#c5f485;color:#123e35;border-color:transparent}
button:hover:enabled{box-shadow:0 0 0 2px #398062}
button:disabled{cursor:default}
.secondary,.option{background:white;border-color:#ced6ce}
.option{text-align:left;overflow-wrap:anywhere}
.correct{background:#e2fac6;border-color:#578d30}
.wrong{background:#ffe6dc;border-color:#c74c30}
progress{width:100%;accent-color:#31775f;margin-top:16px}
footer{padding:18px 4px;color:#526960}
#status:empty{display:none}
@media(max-width:560px){.hero:after{right:-235px}.hero p{max-width:85%}}
</style>
<header>◉ Lens <small>Quiz studio</small></header>
<main>
<div id="home">
<section class="hero"><small>01 / PRACTICE</small>
<h1>Five questions.<br>One topic.</h1>
<p>Choose an answer and learn why it works.</p></section>
<section>
<form id="generate" <?= $key ? '' : 'hidden' ?>>
<label for="topic">What do you want to practice?</label>
<input id="topic" required maxlength="100" placeholder="e.g. PHP design patterns">
<button>Generate AI quiz</button>
</form>
<p id="status" role="status"></p>
<button id="demo">Start photography demo →</button>
<small><?= $key ? 'AI answers can contain mistakes. Only the topic is sent to OpenAI.' : 'Demo mode · Five built-in questions, no API key needed.' ?></small>
</section></div>
<section id="play" hidden aria-live="polite"></section>
</main>
<footer><span>Lens / 05</span><span>Self-paced practice</span></footer>
<script>
const demo = [
  ['Which aperture lets in the most light?', ['f/1.8','f/4','f/8','f/16'],0,'A smaller f-number means a wider opening at the same focal length.'],
  ['Which shutter speed best freezes a cyclist in motion?', ['1/15 s','1/60 s','1/1000 s','1/125 s'],2,'A shorter exposure records less movement during the shot.'],
  ['Which focal length gives the widest view on the same camera?', ['85 mm','24 mm','50 mm','200 mm'],1,'A shorter focal length captures a wider angle of view.'],
  ['What does white balance adjust?', ['Motion blur','Image resolution','Depth of field','Color cast'],3,'White balance compensates for the color of the light illuminating the scene.'],
  ['How can you reduce camera shake during a long exposure?', ['Raise saturation','Use a tripod','Zoom in','Change white balance'],1,'A stable support keeps the camera still while the shutter is open.']
].map(([question,options,answer,why]) => ({question,options,answer,why}));

const $ = id => document.getElementById(id);
const play = $('play');
let quiz, index, score;
function add(tag, text, action) {
  const el = document.createElement(tag);
  el.textContent = text;
  if (action) el.onclick = action;
  play.append(el);
  return el;
}
function start(items) {
  const valid = value => typeof value === 'string' && value.trim();
  if (!Array.isArray(items) || items.length !== 5 || !items.every(q =>
    valid(q.question) && valid(q.why) && Array.isArray(q.options) &&
    q.options.length === 4 && q.options.every(valid) && new Set(q.options).size === 4 &&
    [0,1,2,3].includes(q.answer))) throw Error('Invalid quiz. Please try again.');
  quiz = items;
  index = score = 0;
  $('home').hidden = true;
  play.hidden = false;
  render();
}
function render() {
  play.replaceChildren();
  if (index === quiz.length) {
    add('small','QUIZ COMPLETE');
    add('h1',score + ' / ' + quiz.length);
    add('p',score === 5 ? 'Perfect score!' : 'You got ' + score * 20 + '% correct.');
    add('button','Try again',() => start(quiz)).focus();
    add('button','Back to start',() => {
      play.hidden = true;
      $('home').hidden = false;
      $('demo').focus();
    }).className = 'secondary';
    return;
  }
  const q = quiz[index];
  add('small','Question ' + (index + 1) + ' of 5 · Score ' + score);
  const bar = add('progress','');
  bar.max = 5;
  bar.value = index + 1;
  bar.setAttribute('aria-label','Current question');
  add('h2',q.question);
  const buttons = q.options.map((option,i) => {
    const button = add('button','ABCD'[i] + '   ·   ' + option,() => {
      buttons.forEach(b => b.disabled = true);
      buttons[q.answer].className = 'option correct';
      const right = i === q.answer;
      if (right) score++;
      else button.className = 'option wrong';
      add('p',(right ? 'Correct! ' : 'Correct answer: ' + q.options[q.answer] + '. ') + q.why);
      add('button',index === 4 ? 'See results' : 'Next question →',() => { index++; render(); }).focus();
    });
    button.className = 'option';
    return button;
  });
  buttons[0].focus();
}
$('demo').onclick = () => { $('status').textContent = ''; start(demo); };
$('generate').onsubmit = async event => {
  event.preventDefault();
  const controls = document.querySelectorAll('#home button, #topic');
  controls.forEach(el => el.disabled = true);
  $('status').textContent = 'Writing five questions…';
  try {
    const result = await fetch('./', {method:'POST',headers:{'X-Quiz':'generate'},body:$('topic').value.trim()});
    const data = await result.json();
    if (!result.ok) throw Error(data.error || 'Please try again.');
    start(data.questions);
    $('status').textContent = '';
  } catch (error) {
    $('status').textContent = error.message;
  } finally {
    controls.forEach(el => el.disabled = false);
  }
};
</script>
</html>
