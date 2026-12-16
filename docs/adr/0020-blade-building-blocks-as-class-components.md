# 0020. Reusable Blade Building Blocks As Class Components With Logic In The Class

## Status

Accepted

## Context

Pages, Filament render hooks and mails are composed of reusable Blade building blocks. Some are class
components already (`App\View\Components\VideoCard`, `Page`, `PublicFooter`, `BlogHomepage`), others
are anonymous components (`email-layout`, `email-button`, `token-action-panel`) or partials included
with `@include` (`errors.base`, `emails.partials.*`). At the time of writing 26 views contain `@php`
blocks and 5 views fetch services with `@inject`.

Logic in templates causes the same problems again and again:

- **Logic is invisible.** URLs, selections and conditions built in `@php` blocks are untyped, invisible
  to static analysis and only testable through rendered output.
- **Copies instead of reuse.** A block that is needed twice gets copied, and the copies drift apart.
- **Undeclared inputs.** Which variables a partial needs is declared nowhere; a missing variable only
  shows when the view renders.

Laravel offers two kinds of Blade components: anonymous components (a view with `@props`) and class
components (`Illuminate\View\Component` with its own view). Anonymous components solve the copying.
Typing, testability and logic in the template are only solved by class components.

## Decision

Reusable Blade building blocks that prepare data are built as **class components**. The component
class contains the logic, the view only renders. This ADR applies ADR 0003 (responsibilities) to the
view layer and makes ADR 0018 (Laravel mechanisms) concrete for views.

### Rules

1. **When a class component:** A building block that appears in more than one template **or** prepares
   data (builds URLs, selects records, evaluates conditions on data, calls services) is a class
   component under `App\View\Components\<Area>` (for example `Mail`, `Public`, `Filament`). Its view
   lives under `resources/views/components/<area>/<name>.blade.php` and is used as
   `<x-area.name />`.
2. **Anonymous components only for pure markup:** A building block without any data preparation, such
   as a button or a layout frame that only places the slots and props it receives, may stay an
   anonymous component. As soon as it needs logic, it becomes a class component.
3. **Logic in the class:** Building URLs, selecting data, evaluating conditions on data and calling
   services happens in the class. The view contains **no `@php`** and no `@inject` for services. The
   view keeps only presentation: translations, escaping, loops and conditions on prepared values
   (for example `@if ($downloadUrl !== null)`).
4. **Typed inputs:** The class is `final`. Its constructor receives its inputs typed: models, DTOs,
   `bool` switches with defaults. Services come through constructor injection from the container.
   Models and DTOs are passed in, not raw values collected one by one.
5. **Explicit view data:** `render()` passes all values to the view as an array. Methods that compute
   values are `private`. Laravel exposes public methods of a component as view variables, where they
   would override values of the same name from `render()`.
6. **Naming:** Component classes carry no role suffix, because the class name defines the tag
   (`VideoCard` becomes `<x-video-card />`). ADR 0002 lists them as "View components".
7. **Markdown mails:** Views of components used in Markdown mails are left-aligned. From four spaces
   of indentation the Markdown renderer turns the output into a code block.
8. **Tests:** Every component class gets a unit test (ADR 0001) that checks the view data through
   `render()->getData()` and the view name through `render()->name()`. When an existing block is
   replaced, a snapshot test of the rendered output before and after the change secures the
   conversion (ADR 0023).

The same separation applies to views rendered by Filament render hooks: data they need is prepared in
PHP (the hook callback or a component class), not in the view.

### Existing code

Existing partials and `@php` blocks are not converted in one go. Whoever changes a partial in substance
or includes it in another place converts it into a class component (Boy Scout Rule). Replaced partials
are deleted in the same pull request once nothing includes them anymore.

## Consequences

Positive consequences:

- logic in the view layer is typed, visible to static analysis and testable without rendering
- building blocks are reused instead of copied
- the inputs of a building block are declared by its constructor

Trade-offs:

- a building block consists of two files (class and view) instead of one
- existing views with `@php` blocks deviate and are converted over time
