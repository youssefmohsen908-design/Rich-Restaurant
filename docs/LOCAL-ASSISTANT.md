# Rich Local Assistant

## How it works
The assistant is a local deterministic FAQ and navigation matcher. `AiRestaurantAssistant.php` normalizes Arabic/English input, matches known phrases, and returns fixed bilingual response templates. The prompt file documents its role, boundaries, FAQ rules, and privacy rules.

## Personality (Rich)
- Introduces itself as the AI assistant of the Rich brand; "who are you" → the Rich Café & Restaurant assistant; menu sections, prices, opening hours, contact and complaints are answered from the website data only (nothing is invented).
- Handles identity small talk (who are you / how are you / how can you help me) in the language of the question (Arabic or English).
- Leads customers to sections and products: section links, plus a product-name search (names only) that links to the product or `/menu?q=`.
- Intent order matters (abuse → owner → identity → how are you → help → greeting → …) so "hi, who are you?" is answered as identity.

## No keys and no remote AI
- No OpenAI API, Ollama, hosted model, token, API key, or external AI endpoint.
- No network request is made by the assistant service.
- The assistant endpoint is `POST /assistant/message`, protected by Laravel CSRF and `throttle:30,1` middleware.
- The endpoint is available to guests; authenticated pages such as checkout, profile, and complaints may still require login.

## Add a new FAQ
1. Add Arabic and English trigger phrases to the relevant intent in `app/Services/AiRestaurantAssistant.php`.
2. Write a short safe response in both languages.
3. Add a local relative path only if the intent should navigate to a website section.
4. Never hardcode unverified prices, ingredients, opening hours, availability, delivery fees, or order/payment status.
5. Update `resources/ai-prompts/rich-assistant.txt` and add a test in `tests/Unit/AiRestaurantAssistantTest.php`.
6. Run `php artisan test --filter=AiRestaurantAssistantTest`.

## Important limitation
A prompt text file by itself cannot generate language or reason. This implementation uses explicit phrase matching and fixed answers. It can be expanded by adding more local FAQ rules, but it will not understand every possible paraphrase like a language model.
