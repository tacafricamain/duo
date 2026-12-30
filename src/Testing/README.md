# Testing

Helpers for tests of apps that use Duo: `fillForm()`, `searchTable()`, `callAction()`, `assertSeeRecords()` and so on, on what `Livewire::test()` returns. They are only there while tests run.

They do what a browser does, with the same requests and checks. A button that a person can't see can't be pressed in a test either.

May use: Support, Ui, Schemas, Notifications, Actions, Forms and Tables. How to use them: [docs/testing.md](../../docs/testing.md).
