---
name: clean-architecture
description: How to organize ShopWave's Laravel backend with Clean Architecture and SOLID principles. Use this skill whenever writing PHP backend code — domain entities, use cases, controllers, value objects, DTOs, repositories. Use this skill whenever you're about to write business logic, decide where a new class lives, or refactor an existing one. Use this skill whenever the user mentions "service class", "use case", "action", "domain", "DTO", "repository", or "where should this go".
---

# Clean Architecture for ShopWave (Laravel 11)

This skill explains the four-layer organization of ShopWave's backend, when to apply it strictly, when to relax it, and concrete patterns for each layer.

## The four layers

```
┌──────────────────────────────────────────────────┐
│  Http  (controllers, middleware, requests,       │
│         resources)                               │
│   ↓                                              │
│  Application  (use cases, DTOs, listeners)       │
│   ↓                                              │
│  Domain  (entities, value objects, enums,        │
│           domain services — pure PHP)            │
│   ↑                                              │
│  Infrastructure  (Eloquent models, external      │
│                   adapters, repositories)        │
└──────────────────────────────────────────────────┘
```

**Dependency rule:** code in an inner layer never imports from an outer layer. Domain knows nothing of Laravel. Application knows nothing of HTTP.

But: **don't over-apply this.** A read endpoint that returns a paginated list doesn't need a use case. The trigger to extract a use case is "this involves a business rule or coordinates multiple side effects."

## Where everything lives

### `app/Http/Controllers/Api/Admin/<Resource>Controller.php`
Thin. Maximum responsibilities: pluck request params, call a use case (or a model directly for simple reads), return a Resource.

```php
public function store(StoreProductRequest $request, CreateProduct $useCase): ProductResource
{
    $product = $useCase(StoreProductData::fromRequest($request));
    return new ProductResource($product);
}
```

Anti-pattern:

```php
// DON'T DO THIS
public function store(Request $request) {
    $data = $request->validate([...]);                   // ❌ Use FormRequest
    if ($data['price_cents'] < 0) abort(422, '...');     // ❌ Domain logic in controller
    $product = Product::create($data);                    // ❌ No use case, no events fired
    SomeMail::send(...);                                  // ❌ Side effect not modeled
    return response()->json($product->toArray());        // ❌ Leaks fields, no Resource
}
```

### `app/Http/Requests/<Resource>/<Action>Request.php`
Holds all validation rules + authorization. Custom messages live here.

```php
class StoreProductRequest extends FormRequest
{
    public function authorize(): bool { return $this->user()->can('catalog:write'); }

    public function rules(): array {
        return [
            'title'          => ['required','string','max:200'],
            'slug'           => ['required','string','max:200','regex:/^[a-z0-9-]+$/'],
            'price_cents'    => ['required','integer','min:0'],
            'currency'       => ['required','string','size:3'],
            'inventory_qty'  => ['integer','min:0'],
            'status'         => ['required', new Enum(ProductStatus::class)],
            'seo'            => ['array'],
            'seo.title'      => ['nullable','string','max:120'],
            'seo.description'=> ['nullable','string','max:300'],
        ];
    }
}
```

### `app/Http/Resources/<Resource>Resource.php`
Shapes the API response. Hides fields. Adds derived ones.

```php
class ProductResource extends JsonResource
{
    public function toArray($request): array {
        return [
            'id'             => $this->id,
            'slug'           => $this->slug,
            'title'          => $this->title,
            'description_html'=> $this->description_html,
            'status'         => $this->status->value,
            'price'          => Money::serialize($this->price_cents, $this->currency),
            'inventory_qty'  => $this->inventory_qty,
            'images'         => ProductImageResource::collection($this->whenLoaded('images')),
            'variants'       => ProductVariantResource::collection($this->whenLoaded('variants')),
            'collections'    => CollectionTinyResource::collection($this->whenLoaded('collections')),
            'created_at'     => $this->created_at->toIso8601String(),
        ];
    }
}
```

### `app/Application/<BoundedContext>/<UseCase>.php`
One use case = one invokable class. Use case classes are **never instantiated by hand** — let the container resolve them so dependencies are injected.

```php
namespace App\Application\Catalog;

use App\Models\Product;
use App\Domain\Catalog\ProductStatus;
use Illuminate\Support\Facades\Event;
use App\Events\ProductCreated;

final class CreateProduct
{
    public function __invoke(StoreProductData $data): Product
    {
        $product = Product::create([
            'slug'             => $data->slug,
            'title'            => $data->title,
            'description_html' => $data->description_html,
            'price_cents'      => $data->price_cents,
            'currency'         => $data->currency,
            'inventory_qty'    => $data->inventory_qty,
            'track_inventory'  => $data->track_inventory,
            'status'           => $data->status,
            'seo'              => $data->seo,
        ]);

        if (!empty($data->collection_ids)) {
            $product->collections()->sync($data->collection_ids);
        }

        Event::dispatch(new ProductCreated($product));
        return $product->load(['images','variants','collections']);
    }
}
```

Notice: no validation (FormRequest did it), no HTTP knowledge (no `Request`, no `response()`), no Resource (controller wraps). The use case is testable on its own.

### DTOs (`app/Application/<Context>/Data/<Name>Data.php`)
Readonly classes — immutable input contracts. PHP 8.2+ readonly classes; PHP 8.1 readonly props.

```php
namespace App\Application\Catalog\Data;

use App\Domain\Catalog\ProductStatus;

final readonly class StoreProductData
{
    public function __construct(
        public string $slug,
        public string $title,
        public ?string $description_html,
        public int $price_cents,
        public string $currency,
        public int $inventory_qty,
        public bool $track_inventory,
        public ProductStatus $status,
        public array $seo = [],
        public array $collection_ids = [],
    ) {}

    public static function fromRequest(StoreProductRequest $r): self {
        $v = $r->validated();
        return new self(
            slug:             $v['slug'],
            title:            $v['title'],
            description_html: $v['description_html'] ?? null,
            price_cents:      $v['price_cents'],
            currency:         $v['currency'],
            inventory_qty:    $v['inventory_qty'] ?? 0,
            track_inventory:  $v['track_inventory'] ?? true,
            status:           ProductStatus::from($v['status']),
            seo:              $v['seo'] ?? [],
            collection_ids:   $v['collection_ids'] ?? [],
        );
    }
}
```

### Domain (`app/Domain/<Context>/...`)
Pure PHP. Value objects, enums, domain services, exceptions.

```php
// app/Domain/Catalog/ProductStatus.php
namespace App\Domain\Catalog;

enum ProductStatus: string
{
    case Draft    = 'draft';
    case Active   = 'active';
    case Archived = 'archived';

    public function isVisibleInStorefront(): bool {
        return $this === self::Active;
    }
}
```

```php
// app/Domain/Sales/Money.php
namespace App\Domain\Sales;

final readonly class Money
{
    public function __construct(public int $cents, public string $currency) {
        if ($cents < 0) throw new \InvalidArgumentException('Money cannot be negative.');
    }

    public function add(Money $other): self {
        $this->assertSameCurrency($other);
        return new self($this->cents + $other->cents, $this->currency);
    }

    public function multiply(int $factor): self {
        return new self($this->cents * $factor, $this->currency);
    }

    private function assertSameCurrency(Money $other): void {
        if ($this->currency !== $other->currency) {
            throw new \DomainException("Currency mismatch: {$this->currency} vs {$other->currency}");
        }
    }
}
```

Domain classes are framework-free. They run in isolation, easy to unit-test.

### Infrastructure (`app/Infrastructure/...`)
External adapters. Each adapter implements a domain interface where it makes sense.

```php
// app/Infrastructure/AI/AnthropicClient.php
namespace App\Infrastructure\AI;

use Illuminate\Support\Facades\Http;

final class AnthropicClient
{
    public function __construct(private string $apiKey, private string $model) {}

    /** @return \Generator<array{type:string, ...}> Yields parsed SSE events. */
    public function streamMessages(array $messages, array $opts = []): \Generator
    {
        // ... uses Http::withOptions(['stream' => true]) + parse SSE ...
    }
}
```

Registered in a service provider so `app(AnthropicClient::class)` returns the configured one.

## SOLID, applied to ShopWave

SOLID isn't a checklist to recite — it's five lenses you look through at decision points. Each principle is paired here with the ShopWave situation that surfaces it, the wrong way that "feels easier" in the moment, and the pragmatic rule we actually apply during the live build.

### S — Single Responsibility Principle

> *A class should have one reason to change.*

**The lens:** When the business changes a rule, only one class should need editing.

**ShopWave example.** `CreateProduct` creates a product, attaches images and variants, and fires a `ProductCreated` event. That's it. It does NOT send the merchant a confirmation email. It does NOT update the search index. It does NOT call any webhook subscribers. Those are independent listeners on the event.

```php
// ❌ God use case — every business change reaches into this file
class CreateProduct
{
    public function execute(CreateProductData $data): Product
    {
        $product = Product::create([...]);
        $product->images()->createMany($data->images);
        // Marketing changes wording → edit this file
        Mail::to($data->user)->send(new ProductCreatedMail($product));
        // Search team swaps Algolia for Meilisearch → edit this file
        $this->algolia->index('products')->saveObject($product->toArray());
        // Ops adds a new Slack channel → edit this file
        Http::post(config('slack.webhook'), ['text' => "Product created: {$product->title}"]);
        return $product;
    }
}

// ✅ Single responsibility — one job, broadcast an event for the rest
class CreateProduct
{
    public function execute(CreateProductData $data): Product
    {
        $product = Product::create([...]);
        $product->images()->createMany($data->images);
        event(new ProductCreated($product));
        return $product;
    }
}

// Listeners live in independent files, change independently
class SendProductCreatedEmail { public function handle(ProductCreated $e): void { /* ... */ } }
class IndexProductInSearch    { public function handle(ProductCreated $e): void { /* ... */ } }
class NotifySlack             { public function handle(ProductCreated $e): void { /* ... */ } }
```

**Pragmatic note.** SRP applies at the **class** level, not the method level. A use case can absolutely have private helpers that do multiple things. The test: if you find yourself saying "...and also..." when describing what a class does, it's two classes.

### O — Open/Closed Principle

> *Open for extension, closed for modification.*

**The lens:** Adding a new variant of something should mean adding a file, not editing an existing one.

**ShopWave example.** Adding a new section type (`image_gallery`) to the page builder requires:

1. Append an entry to `SectionTypes::all()`
2. Create `frontend/src/components/storefront/sections/ImageGallery.vue`
3. Create `frontend/src/components/builder/inspectors/ImageGalleryInspector.vue`
4. Register both in the renderer/inspector maps

**Zero** existing files are modified. The dispatcher (`SectionRenderer.vue`) was written once and never touched again, even as 30 section types accrue over time.

```php
// ❌ Switch-statement bloat — every new type ships a regression risk
class SectionDispatcher
{
    public function render(Section $section): string
    {
        switch ($section->type) {
            case 'hero':         return $this->renderHero($section);
            case 'rich_text':    return $this->renderRichText($section);
            case 'testimonials': return $this->renderTestimonials($section);
            // ← every new type forces a re-test of this file
        }
    }
}

// ✅ Registry — new entries append, dispatcher untouched
class SectionTypes
{
    public static function all(): array
    {
        return [
            'hero'      => ['renderer' => HeroSection::class,    /* ... */],
            'rich_text' => ['renderer' => RichTextSection::class,/* ... */],
            // append new types here; nothing else changes
        ];
    }
}
```

The same pattern drives our AI prompts (`PromptRegistry` maps kind → class) and our payment gateways (when we add PayHere or LankaQR later, the existing Stripe path doesn't move).

**Pragmatic note.** Open/closed earns its keep when you have **three or more variants** of the same concept. With two, an `if/else` is cheaper. Don't build a registry on day one for a binary choice.

### L — Liskov Substitution Principle

> *Subtypes must be substitutable for their base types without breaking callers.*

**The lens:** If a caller depends on an interface, swapping one implementation for another must not change observable behavior beyond what the interface promises.

**ShopWave example.** `AiClient` interface defines `streamMessages(...): \Generator`. We have two implementations:

- `AnthropicClient` — real HTTP streaming from Anthropic
- `FakeAiClient` — yields pre-canned text word-by-word, used for offline demos and tests

The `StreamController` doesn't know or care which one it has. It iterates the generator, forwards chunks as SSE. Toggle via `.env` → `AI_DRIVER=fake|anthropic`. Caller code never changes.

```php
interface AiClient
{
    public function streamMessages(array $messages, ?string $system = null): \Generator;
    // contract: yields ['type' => 'text', 'text' => ...]
    //          | ['type' => 'usage', 'input_tokens' => int, 'output_tokens' => int]
    //          | ['type' => 'done']
    //          | ['type' => 'error', 'message' => ...]
}

final class AnthropicClient implements AiClient { /* real HTTP SSE */ }
final class FakeAiClient    implements AiClient { /* canned text, same yield shape */ }
```

**The trap.** Liskov is not just about method signatures matching — it's about **behavior** matching. If `FakeAiClient` yielded `['kind' => 'text', 'content' => ...]` instead of `['type' => 'text', 'text' => ...]`, the controller would crash in tests even though the type signature is identical. That's a Liskov violation hiding behind a clean interface.

**Pragmatic note.** When you design an interface, write it from the *consumer's* perspective and document the behavioral contract in a comment block above the interface. Then audit every implementation against that contract, not just the method signatures.

### I — Interface Segregation Principle

> *Clients shouldn't depend on methods they don't use.*

**The lens:** Many small interfaces beat one fat interface. A class can implement several small interfaces if it does several things.

**ShopWave example.** `AiClient` has exactly **one** method — `streamMessages()`. We do NOT have a fat `AiService` interface bundling `streamMessages` + `generateImage` + `transcribeAudio` + `countTokens` + `listModels`, even though Anthropic's API supports those. The interface stays narrow on purpose.

```php
// ❌ Fat interface — every fake implementation must stub methods nobody uses
interface AiService
{
    public function streamMessages(array $messages): \Generator;
    public function generateImage(string $prompt): string;
    public function transcribeAudio(string $url): string;
    public function listModels(): array;
    public function countTokens(string $text): int;
}

// FakeAiClient now has to stub 5 methods. 4 of them are never called in tests.
// Refactoring becomes a chore: change the interface, every implementation breaks.

// ✅ Segregated — small, intentional interfaces
interface AiClient        { public function streamMessages(array $messages): \Generator; }
interface ImageGenerator  { public function generateImage(string $prompt): string; }
interface TokenCounter    { public function countTokens(string $text): int; }

// AnthropicClient can implement multiple; FakeAiClient implements only what tests need.
```

**Pragmatic note.** For webinar pace, this principle mostly tells us **not** to do things. Don't speculatively bundle methods into an interface "in case we need them later." Add a method to the interface the day the second caller demands it.

### D — Dependency Inversion Principle

> *High-level modules shouldn't depend on low-level modules. Both should depend on abstractions.*

**The lens:** Business logic shouldn't import frameworks, vendors, or database libraries directly. It should declare what it needs as an interface, and the container wires the concrete one.

**ShopWave example.** The `MarkOrderPaid` use case (Application layer) needs to decrement inventory and notify the customer. It declares its needs as interfaces from the Domain layer:

```php
// app/Domain/Order/InventoryService.php
interface InventoryService
{
    public function decrement(string $productId, int $qty): bool;  // false if oversold
}

// app/Domain/Order/CustomerNotifier.php
interface CustomerNotifier
{
    public function notifyOrderPaid(Order $order): void;
}

// app/Application/Order/MarkOrderPaid.php — high-level, framework-agnostic
final class MarkOrderPaid
{
    public function __construct(
        private InventoryService $inventory,
        private CustomerNotifier $notifier,
    ) {}

    public function execute(Order $order): void
    {
        foreach ($order->lineItems as $line) {
            $ok = $this->inventory->decrement($line->productId, $line->qty);
            if (! $ok) {
                Log::critical('Oversold', ['order_id' => $order->id, 'product_id' => $line->productId]);
            }
        }
        $order->markAsPaid();
        $this->notifier->notifyOrderPaid($order);
    }
}

// app/Infrastructure/Persistence/EloquentInventoryService.php — low-level
final class EloquentInventoryService implements InventoryService
{
    public function decrement(string $productId, int $qty): bool
    {
        return Product::query()
            ->where('id', $productId)
            ->where('inventory_quantity', '>=', $qty)
            ->decrement('inventory_quantity', $qty) > 0;
    }
}

// app/Infrastructure/Mail/MailableCustomerNotifier.php — low-level
final class MailableCustomerNotifier implements CustomerNotifier
{
    public function notifyOrderPaid(Order $order): void
    {
        Mail::to($order->email)->send(new OrderPaidMail($order));
    }
}
```

The arrows of dependency:

```
   Application ──depends on──▶ Domain (interfaces)
                                  ▲
                                  │ implements
   Infrastructure ───────────────┘
```

Domain depends on nothing. Application depends only on Domain. Infrastructure depends on both — but business logic never reaches *into* infrastructure. That's the inversion: in a naive design the high-level use case would call Eloquent directly; here, low-level Eloquent serves the high-level use case's interface.

**Pragmatic note for webinar speed.** Don't invert dependencies for things that genuinely have one implementation forever — a slug generator, a UUID maker, a money formatter. Inversion earns its keep when you have OR will plausibly soon have a **second** implementation: a test double, an alternate provider (Stripe → PayHere), a feature-flagged variant. For ShopWave v1, we invert exactly four places: `AiClient`, `PaymentGateway`, `InventoryService`, and `CustomerNotifier`. Everything else uses concrete classes.

---

## SOLID red flags — review heuristics

Spot these in a PR and stop the merge:

| Smell | Likely violation | Fix |
|---|---|---|
| A class named `XService` with 14 public methods | **S** — God class | Split by use case; one class per command |
| Every new section/payment/AI provider edits the same `switch` | **O** — Closed for extension | Registry/strategy pattern |
| Tests pass with the fake but production crashes on the same input | **L** — Behavioral substitutability broken | Document the interface contract, audit implementations against it |
| Adding one method to an interface breaks 12 unrelated classes | **I** — Fat interface | Split into multiple narrow interfaces |
| You can't unit-test a use case without spinning up MySQL + Stripe + Anthropic | **D** — Direct dependency on low-level concretes | Extract the interface, wire via container |

Each red flag compounds. Catch them at PR time, not at hour-three of debugging a production incident.

## When to skip the layers

A simple "list my collections" endpoint:

```php
// Acceptable
public function index(Request $request) {
    $collections = Collection::query()
        ->orderBy('position')
        ->paginate(50);
    return CollectionResource::collection($collections);
}
```

No use case needed. No DTO. No domain. The layered approach is for **commands** (changes that have business meaning), not for simple **queries**.

Rule of thumb: **commands go through use cases; queries can go straight from controller to Eloquent.**

## When NOT to introduce a repository

Don't write `ProductRepository` just because clean-arch lit said to. Laravel's Eloquent IS the repository. Add a real repository class only when:
- You have a domain entity that needs to be reconstituted from multiple data sources.
- You're swapping out the persistence (rare).
- Your queries are getting hairy enough that they need a name (`SearchActiveProductsInPriceRange`) — and even then, an `Action` or `QueryObject` is often cleaner than a "Repository".

## Folder layout cheat-sheet

```
app/
├── Domain/
│   ├── Catalog/    (ProductStatus enum, Slug VO, ProductDoesNotMeetMinimum exception)
│   ├── Sales/      (Money, OrderStatus, LineItemSnapshot)
│   ├── Storefront/ (PageKind, SectionTypes registry, ThemeTokens VO)
│   ├── Identity/   (Role, RolePermissions, Plan)
│   └── AI/         (AiKind enum, PromptTone enum)
├── Application/
│   ├── Catalog/    (CreateProduct, UpdateProduct, ArchiveProduct, ...Data DTOs)
│   ├── Sales/      (PlaceOrder, FulfillOrder, RefundOrder)
│   ├── Storefront/ (CreatePage, ReorderSections, SaveTheme, PublishTheme)
│   └── AI/         (StartGeneration, RunGeneration -- streams)
├── Infrastructure/
│   ├── AI/         (AnthropicClient, GenerationStreamProxy)
│   ├── Payments/   (StripeGateway)
│   └── Storefront/ (CustomDomainResolver)
├── Http/Controllers/Api/Admin/  (thin controllers, one per resource)
├── Http/Requests/<Resource>/    (FormRequest classes)
├── Http/Resources/              (API Resource classes)
├── Models/                      (Eloquent — uses BelongsToStore trait)
└── Events/, Listeners/, Policies/, Providers/
```

## Final checklist before submitting a use case

- [ ] Single responsibility — does one thing.
- [ ] Constructor injection for collaborators (clients, gateways).
- [ ] Accepts a DTO (or primitive args for trivial cases).
- [ ] Returns a domain object or Eloquent model — never an HTTP Response.
- [ ] Fires events for side effects rather than calling other services inline.
- [ ] No `Request`, `response()`, `redirect()`, `view()`, `auth()` inside the use case.
- [ ] Idempotent or clearly documented as not.
