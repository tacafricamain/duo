# Filament parity list

What "does everything Filament does" means, feature by feature. Measured against Filament 5.12 (December 2026).

- **Task** is the number in the [roadmap](../ROADMAP.md).
- **Target:** `1.0` must be there for the first stable release. `later` is planned after it. `no` is a deliberate choice, with the reason given.
- Tick a row when it meets the roadmap's definition of done.

Where Duo's name is the same as Filament's, the second column says "same".

## Panels

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | Panel provider, several panels, `id`, `path`, `domain`, `domains`, `homeUrl` | same | 2.1 | 1.0 |
| [x] | `discoverPages`, `discoverWidgets`, `discoverClusters`, `discoverLivewireComponents` | same | 2.2 | 1.0 |
| [x] | `discoverResources` | same | 6.1 | 1.0 |
| [x] | `cacheComponents` and `filament:optimize` | `duo:optimize` | 2.2 | 1.0 |
| [x] | `middleware`, `authMiddleware`, `persistentMiddleware`, `authGuard`, `authPasswordBroker` | same, with `persistent: true` for the third | 2.1 | 1.0 |
| [x] | `routes`, `authenticatedRoutes` | same | 2.3 | 1.0 |
| [ ] | `tenantRoutes`, `authenticatedTenantRoutes` | same | 9.1 | 1.0 |
| [ ] | Custom addresses for account pages (`loginRouteSlug`, `registrationRouteSlug`, `passwordResetRoutePrefix`, `emailVerificationRoutePrefix`, `multiFactorAuthenticationRoutePrefix`, `tenantRoutePrefix` and similar) | One `paths([...])` method | 2.3, 2.11 | 1.0 |
| [ ] | Replace built-in parts (`livewireComponents`, `sidebarLivewireComponent`, `topbarLivewireComponent`, `databaseNotificationsLivewireComponent`) | same | 2.5, 2.9 | 1.0 |
| [x] | `brandName`, `brandLogo`, `brandLogoHeight`, `darkModeBrandLogo`, `favicon` | same | 2.8 | 1.0 |
| [x] | `colors` (palette per role) | `seed()` for the whole palette, `colors()` to override one role | 1.2, 2.8 | 1.0 |
| [ ] | `font`, `monoFont`, `serifFont` | same | 2.8 | 1.0 |
| [ ] | `icons` (replace interface icons) | same | 1.4 | 1.0 |
| [x] | `darkMode`, `defaultThemeMode`, `themeSwitcher` | `darkMode`, `defaultTheme`, `themeSwitcher` | 2.7 | 1.0 |
| [ ] | `theme`, `viteTheme`, `make:filament-theme` | Tokens need no build; `make:duo-theme` for a full stylesheet | 1.1, 1.5 | 1.0 |
| [ ] | `maxContentWidth`, `simplePageMaxContentWidth` | same | 2.14 | 1.0 |
| [ ] | `topbar`, `topNavigation` | same | 2.4 | 1.0 |
| [x] | `sidebarWidth`, `sidebarCollapsibleOnDesktop`, `sidebarFullyCollapsibleOnDesktop`, `collapsedSidebarWidth` | `sidebar()` with rail, hidden and fixed modes. Widths are tokens | 2.5 | 1.0 |
| [x] | `spa`, `spaUrlExceptions` | On by default, same exceptions | 2.6 | 1.0 |
| [x] | `unsavedChangesAlerts` | same | 3.22 | 1.0 |
| [x] | `databaseTransactions` | same | 4.5, 6.3 | 1.0 |
| [x] | `errorNotifications`, `registerErrorNotification`, `disabledErrorNotification`, `hiddenErrorNotification` | same | 2.17 | 1.0 |
| [x] | `strictAuthorization` | Always strict. `$needsPolicy = false` for one resource | 6.1 | 1.0 |
| [ ] | `readOnlyRelationManagersOnResourceViewPagesByDefault` | same | 8.3 | 1.0 |
| [x] | `resourceCreatePageRedirect`, `resourceEditPageRedirect` | same | 6.3 | 1.0 |
| [ ] | `renderHook` | same | 2.9, 11.3 | 1.0 |
| [x] | `assets`, `FilamentAsset` registration, lazy scripts | `Asset` | 2.9 | 1.0 |
| [x] | `broadcasting` | same | 4.15 | 1.0 |
| [ ] | `plugin`, `plugins` | same | 11.1 | 1.0 |
| [ ] | `defaultAvatarProvider` | Initials drawn locally, no outside service | 1.7 | 1.0 |
| [ ] | CSS hooks (`fi-*` classes) | `duo-*` classes, documented | 11.3 | 1.0 |

## Navigation and pages

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `navigationGroups`, `navigationItems`, `navigation` builder, icons, badges, parent items, `collapsibleNavigationGroups` | same | 2.4 | 1.0 |
| [x] | Clusters | same | 2.16 | 1.0 |
| [x] | `subNavigationPosition` and record sub-navigation | same | 2.16, 6.6 | 1.0 |
| [x] | `breadcrumbs` | same | 2.14 | 1.0 |
| [x] | `userMenu`, `userMenuItems` | Account menu | 2.12 | 1.0 |
| [x] | Custom pages, header actions, authorization | same | 2.14 | 1.0 |
| [ ] | Dashboard, several dashboards, dashboard filters | same | 2.15, 8.10, 8.11 | 1.0 |
| [ ] | `globalSearch`, `globalSearchKeyBindings`, `globalSearchDebounce`, `globalSearchFieldSuffix`, `globalSearchResourceOptIn`, result details and actions | Command palette | 8.15 | 1.0 |

## Users and tenancy

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `login`, `registration`, `passwordReset`, `emailVerification`, `emailChangeVerification` | same | 2.10, 2.11 | 1.0 |
| [ ] | `profile`, `simpleProfilePage` | same | 2.12 | 1.0 |
| [x] | `FilamentUser` contract, `canAccessPanel` | `DuoUser` | 2.13 | 1.0 |
| [x] | `revealablePasswords` | same | 3.12 | 1.0 |
| [ ] | `multiFactorAuthentication`: app and email codes, recovery codes, required mode | same | 9.7 | 1.0 |
| [ ] | `tenant`, slug and domain routing, `tenantSwitcher`, `searchableTenantMenu`, `tenantMenuItems` | same | 9.1 | 1.0 |
| [ ] | `tenantMiddleware`, resource scoping | Scoping also covers select options, unique rules, exports and jobs | 9.2 | 1.0 |
| [ ] | `tenantRegistration`, `tenantProfile` | same | 9.4 | 1.0 |
| [ ] | `tenantBillingProvider`, `requiresTenantSubscription` | Billing contract | 9.5 | 1.0 |

## Resources

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `ListRecords`, `CreateRecord`, `EditRecord`, `ViewRecord` | same | 6.2 | 1.0 |
| [x] | `ManageRecords` (dialogs only) | same | 6.2 | 1.0 |
| [x] | List tabs | same | 6.4 | 1.0 |
| [x] | Lifecycle hooks and data mutation | same | 6.3 | 1.0 |
| [x] | Create with a wizard, "create another" | same | 3.10, 4.11 | 1.0 |
| [x] | Singular resources | same | 6.5 | 1.0 |
| [x] | Nested resources | same | 6.5 | 1.0 |
| [ ] | Relation managers, groups, lazy loading, combined with content tabs | same | 8.3 | 1.0 |
| [ ] | `ManageRelatedRecords` | same | 8.5 | 1.0 |
| [ ] | Widgets on resource pages, `ExposesTableToWidgets` | same | 8.11 | 1.0 |
| [x] | Custom resource pages | same | 6.6 | 1.0 |
| [ ] | Configurable resources and pages (for plugins) | same | 11.1 | 1.0 |
| [x] | Separate schema and table classes, code quality layout | Generator option | 6.7 | 1.0 |

## Schemas

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `Grid`, `Group`, `Flex`, `Section`, `Fieldset`, `FusedGroup` | same | 3.8 | 1.0 |
| [x] | `Tabs` | same | 3.9 | 1.0 |
| [x] | `Wizard` | same | 3.10 | 1.0 |
| [x] | `Callout`, `EmptyState` | same | 3.11 | 1.0 |
| [x] | `Text`, `Icon`, `Image`, `Html`, `UnorderedList` | same | 3.11 | 1.0 |
| [x] | `View`, `Livewire`, `Form` | same | 3.11 | 1.0 |
| [ ] | `RenderHook`, `EmbeddedSchema`, `EmbeddedTable`, `Actions` | same | 4.8, 5.24 | 1.0 |
| [x] | Utility injection, `Get`, `Set`, JavaScript conditions | same | 3.2, 3.5 | 1.0 |
| [x] | Partial rendering | Only what looks different is sent, by itself | 3.6 | 1.0 |
| [ ] | Deferred loading | Islands | 5.7 | 1.0 |
| [x] | Custom components | same | 3.11 | 1.0 |
| [ ] | JavaScript schema components | same | 7.11 | 1.0 |

## Form fields

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `TextInput` | same | 3.12 | 1.0 |
| [x] | `Textarea` | same | 3.13 | 1.0 |
| [x] | `Select` | same | 3.14 | 1.0 |
| [x] | `Select` with create and edit option dialogs | same | 4.16 | 1.0 |
| [x] | `MultiSelect` (deprecated in Filament) | `Select::multiple()` | 3.14 | no: one way is enough |
| [x] | `Checkbox`, `CheckboxList`, `Radio`, `Toggle`, `ToggleButtons` | same | 3.15 | 1.0 |
| [x] | `DatePicker`, `TimePicker`, `DateTimePicker` | same | 3.16 | 1.0 |
| [x] | `Hidden` | same | 3.17 | 1.0 |
| [ ] | `Placeholder` (deprecated in Filament) | `TextEntry` | 8.1 | no: replaced |
| [ ] | `FileUpload`, image editor, avatar mode | same | 7.3, 7.4 | 1.0 |
| [ ] | `RichEditor`, custom blocks, merge tags, mentions, plugins | same | 7.5, 7.6 | 1.0 |
| [ ] | `MarkdownEditor`, `CodeEditor` | same | 7.7 | 1.0 |
| [ ] | `Repeater`, table layout, simple mode, relationship saving | same | 7.1 | 1.0 |
| [ ] | `RelationshipRepeater` (deprecated in Filament) | `Repeater::relationship()` | 7.1 | no: replaced |
| [ ] | `Builder` | same | 7.2 | 1.0 |
| [ ] | `TagsInput`, `KeyValue`, `ColorPicker`, `Slider`, `OneTimeCodeInput` | same | 7.8 | 1.0 |
| [ ] | `MorphToSelect`, `TableSelect`, `ModalTableSelect` | same | 7.9 | 1.0 |
| [x] | `ViewField`, custom fields | same, with `make:duo-field` | 3.17 | 1.0 |
| [ ] | `LivewireField`, JavaScript fields | same | 7.11 | 1.0 |
| [x] | Validation rules as methods | same | 3.18, 3.19 | 1.0 |
| [x] | Relationship saving | same | 3.21 | 1.0 |

## Tables

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `TextColumn`, with `badge` | same, with `chip()` | 5.8 | 1.0 |
| [x] | `IconColumn`, `ImageColumn`, `ColorColumn`, `ViewColumn` | same | 5.9 | 1.0 |
| [x] | `BadgeColumn`, `BooleanColumn`, `TagsColumn` (deprecated in Filament) | `TextColumn::chip()`, `IconColumn::boolean()` | 5.8, 5.9 | no: replaced |
| [x] | `SelectColumn`, `ToggleColumn`, `TextInputColumn`, `CheckboxColumn` | same | 5.10 | 1.0 |
| [x] | `ColumnGroup` | same | 5.11 | 1.0 |
| [x] | Column manager, reordering | same, saved per user | 5.12 | 1.0 |
| [x] | Search and sort, relation columns, session persistence | same | 5.2, 5.3, 5.6 | 1.0 |
| [x] | Pagination modes and page options | same | 5.4 | 1.0 |
| [x] | `Filter`, `SelectFilter`, `TernaryFilter`, `TrashedFilter` | same, plus date range | 5.13 | 1.0 |
| [x] | `MultiSelectFilter` (deprecated in Filament) | `SelectFilter::multiple()` | 5.13 | no: replaced |
| [x] | Filter indicators | Removable chips | 5.14 | 1.0 |
| [x] | Filter layouts, deferred filters | same | 5.15 | 1.0 |
| [ ] | `QueryBuilder`: `TextConstraint`, `NumberConstraint`, `DateConstraint`, `BooleanConstraint`, `SelectConstraint`, `RelationshipConstraint` | same | 8.6 | 1.0 |
| [x] | Record, header, toolbar and bulk actions, `recordUrl`, `recordAction` | same | 5.16 | 1.0 |
| [x] | Bulk selection, select all, selectable limits | same | 5.17 | 1.0 |
| [x] | Row reordering | same, with keyboard | 5.18 | 1.0 |
| [x] | Grouping; summarizers `Average`, `Count`, `Range`, `Sum`, `Values` | same | 5.19 | 1.0 |
| [x] | Layouts: `Split`, `Stack`, `Panel`, `Grid`, stacked on mobile | same; the phone list is automatic | 5.21, 5.22 | 1.0 |
| [x] | Empty state, `poll`, `deferLoading`, `striped`, skeletons, read-only mode | same | 5.20 | 1.0 |
| [x] | Custom data (arrays and APIs) | same | 5.1 | 1.0 |

## Infolists

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [ ] | `TextEntry`, `IconEntry`, `ImageEntry`, `ColorEntry`, `CodeEntry`, `KeyValueEntry`, `RepeatableEntry`, `ViewEntry` | same | 8.1 | 1.0 |

## Actions

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `Action`, `ActionGroup`, `BulkAction`, `BulkActionGroup` | same, with `ActionGroup` for both | 4.1, 4.2, 5.16 | 1.0 |
| [ ] | `SelectAction` | Display mode of `Action` | 4.2 | 1.0 |
| [x] | `ButtonAction`, `IconButtonAction` (deprecated in Filament) | `Action::button()`, `Action::iconButton()` | 4.2 | no: replaced |
| [x] | Dialogs: confirmation, form, wizard, content, slide-over, nested | same | 4.3, 4.4 | 1.0 |
| [x] | Lifecycle hooks, `halt`, `cancel`, rate limiting, key bindings | same | 4.1, 4.5, 4.7 | 1.0 |
| [x] | `CreateAction`, `EditAction`, `ViewAction`, `DeleteAction`, `ReplicateAction`, `RestoreAction`, `ForceDeleteAction` | same | 4.11 | 1.0 |
| [ ] | `DeleteBulkAction`, `RestoreBulkAction`, `ForceDeleteBulkAction` | same | 5.17 | 1.0 |
| [ ] | `AttachAction`, `DetachAction`, `AssociateAction`, `DissociateAction`, `DetachBulkAction`, `DissociateBulkAction` | same | 8.4 | 1.0 |
| [ ] | `ImportAction`, importers | same, plus XLSX | 8.12 | 1.0 |
| [ ] | `ExportAction`, `ExportBulkAction`, exporters | same | 8.13 | 1.0 |

## Notifications

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | Flash notifications, actions, JavaScript API | Snackbars | 4.13 | 1.0 |
| [x] | `databaseNotifications`, `databaseNotificationsPolling`, `lazyLoadedDatabaseNotifications` | Side sheet | 4.14, 4.15 | 1.0 |
| [x] | Broadcast notifications | same | 4.15 | 1.0 |

## Widgets

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [ ] | `StatsOverviewWidget` | same | 8.8 | 1.0 |
| [ ] | `ChartWidget`: line, bar, pie, doughnut | same | 8.9 | 1.0 |
| [ ] | `ChartWidget`: radar, polar area, bubble, scatter | same | 8.9 | 1.0 |
| [ ] | One class per chart type: `LineChartWidget`, `BarChartWidget`, `PieChartWidget`, `DoughnutChartWidget`, `RadarChartWidget`, `PolarAreaChartWidget`, `BubbleChartWidget`, `ScatterChartWidget` (deprecated in Filament) | `ChartWidget` with a type | 8.9 | no: replaced |
| [ ] | `TableWidget`, custom and JavaScript widgets | same | 8.10 | 1.0 |

## Blade components

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | Button, icon button, link, badge, avatar | `<x-duo::...>` | 1.6, 1.7 | 1.0 |
| [x] | Callout, empty state, loading indicator, notifications | same | 1.8 | 1.0 |
| [ ] | Input, input wrapper, select, checkbox, radio, toggle, one-time code input | same | 1.9, 1.10, 7.8 | 1.0 |
| [x] | Section, fieldset, tabs, pagination, breadcrumbs, dropdown, modal | same | 1.12, 1.13 | 1.0 |
| [x] | Form and schema in your own Livewire components | same | 3.23 | 1.0 |
| [ ] | Action, infolist, table and widget in your own Livewire components | same | 4.8, 5.24 | 1.0 |

## Tooling and docs

| Done | Filament | Duo | Task | Target |
|---|---|---|---|---|
| [x] | `filament:install`, `make:filament-panel`, `make:filament-user`, `make:filament-page` | `duo:install`, `make:duo-*` | 2.18 | 1.0 |
| [x] | `make:filament-resource` with `--generate`, `--simple`, `--view`, `--soft-deletes` | same options. Sees by itself that a model has `SoftDeletes` | 6.7 | 1.0 |
| [ ] | Generators for relation managers, clusters, widgets, themes, forms, tables, fields, columns, entries, exporters, importers, rich editor blocks | same | With each feature | 1.0 |
| [ ] | `filament:upgrade` | `duo:upgrade` | 12.8 | 1.0 |
| [ ] | `filament:about`, `filament:check-translations` | `duo:doctor`, translation check | 2.18, 11.13 | 1.0 |
| [x] | File generation customisation, publishable stubs | same | 6.7 | 1.0 |
| [x] | Modular architecture (domain-driven apps) | Discovery paths per module | 2.2 | 1.0 |
| [ ] | Enums with labels, colours, icons and descriptions | same contracts | 3.14, 5.8 | 1.0 |
| [x] | Database compatibility | Four databases in CI | 0.5 | 1.0 |
| [ ] | Deployment guide | Also covers cPanel | 10.14 | 1.0 |
| [ ] | Security guide | same | 12.4 | 1.0 |
| [ ] | Testing helpers: resources, schemas, tables, actions, notifications, imports, exports | same, plus `assertTenantIsolation` | 6.10, 8.12, 8.13, 9.6 | 1.0 |
| [ ] | AI guidelines | Laravel Boost guidelines and skills | 11.10 | 1.0 |
| [ ] | Plugin guides, panel and standalone | same, with a skeleton | 11.1, 11.2 | 1.0 |
| [ ] | Translations into many languages | Five at first, more from contributors | 11.13 | 1.0 |
| [ ] | Official Spatie media library, tags and settings plugins | Media and tags as plugins; settings is an extra | 10.4 | later (settings: 1.0) |

## Only in Duo

| Done | Feature | Task | Target |
|---|---|---|---|
| [x] | View models and `duo:eject`: any screen in your own Blade, same engine | 3.7, 5.7, 6.9 | 1.0 |
| [ ] | Automatic phone lists, bottom bar, full-screen dialogs | 1.14, 5.21 | 1.0 |
| [ ] | One seed colour for the whole palette | 1.2 | 1.0 |
| [x] | Optimistic actions and undo | 4.9, 4.12 | 1.0 |
| [ ] | Passkeys, session list, invitations | 9.8, 9.10, 9.11 | 1.0 |
| [ ] | Tenant isolation assertion | 9.6 | 1.0 |
| [ ] | Saved views | 8.7 | 1.0 |
| [ ] | Permissions, action log, recycle bin, settings, impersonation | 10.1 to 10.5 | 1.0 |
| [ ] | Installable app, web push, app lock | 10.6 to 10.8 | 1.0 |
| [ ] | Schedule grid, board, comments, announcements, health page | 10.9 to 10.13 | 1.0 |
| [ ] | Filament converter | 11.4 | 1.0 |
