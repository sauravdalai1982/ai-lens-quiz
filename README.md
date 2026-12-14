# AI Lens Quiz

Practice a topic in five questions. Pick an answer to see the correct choice and a short explanation, then retry the set to improve your score.

**Try it without an account or API key.** The built-in photography quiz covers aperture, shutter speed, focal length, white balance and camera shake. It runs entirely in the browser after the page loads.

## Run locally

With PHP 8.4 installed, run these commands from a terminal.

```sh
git clone https://github.com/sauravdalai1982/ai-lens-quiz.git
cd ai-lens-quiz
php -S 127.0.0.1:8080 -t public
```

Open [localhost:8080](http://127.0.0.1:8080) and select **Start photography demo**.

For DDEV, run `ddev start` and `ddev launch` from the repository root instead of starting the PHP server. The project configuration selects PHP 8.4 and serves only the public directory.

## Optional AI generation

Leave the server environment unchanged for demo mode. For local AI practice, enable PHP cURL and supply `OPENAI_API_KEY` to the PHP process through your environment or a secret manager. Restart the server and refresh the page. Never paste credentials into source files, client scripts or committed DDEV configuration.

Enter a topic such as *PHP dependency injection* and select **Generate AI quiz**. The PHP endpoint sends the topic to the OpenAI Responses API using gpt-4.1-mini. One request generates all five questions, answer choices and explanations. API usage may incur charges. Keep private information out of topics and verify generated material.

## Design and limits

- PHP requests structured JSON and returns a generic error if generation fails. JavaScript checks the question count, choice format and answer indices before display.
- Answers and scores stay in the browser. Refreshing clears progress. The answer key is visible to learners, so use this for practice only.
- The 15-second session cooldown is for local use. Before exposing a paid endpoint publicly, require authentication and enforce server-wide rate and spending limits.
- GitHub hosts the source. Running the application requires a PHP server.

## Checks

Run `node check.cjs` with a recent Node.js version. The offline test uses a small DOM substitute to check scoring, retries and simulated AI responses. It needs no third-party packages or API credentials.

Run `php -l public/index.php` to check PHP syntax. To check demo mode manually, start without a key, finish the five questions, retry and verify the score resets.
