# Feature Spec: Dashboard Navigation

## Goal

Improve the shared Admin and Staff dashboard shell with clear, responsive navigation while preserving existing routes, permissions, notifications, and account actions.

## Existing rendering points

- Shared Blade shell: `resources/views/layouts/member-management.blade.php`
- Navigation links: `resources/views/layouts/partials/operations-navigation.blade.php`
- Navigation behavior: `resources/js/app.js`
- Layout and responsive styling: `resources/css/app.css`

## Acceptance Criteria

1. On desktop, the sidebar starts expanded and shows an icon and label for each existing navigation link. A toggle switches between expanded and icon-only views. Collapsed links retain accessible names.
2. The current page is clearly highlighted in the sidebar.
3. The top header shows the current page title on the left and the existing notification and account controls on the right.
4. The top header never covers the dashboard greeting or other content, including after a refresh or when changing the sidebar width.
5. On mobile, the sidebar opens from a menu button and can be dismissed. The header and page fit the viewport without horizontal scrolling.
6. Existing links, permissions, notification behavior, and account actions continue to work.

## Scope constraints

Limit implementation edits to the shared navigation, header, and layout spacing required to satisfy these criteria.
