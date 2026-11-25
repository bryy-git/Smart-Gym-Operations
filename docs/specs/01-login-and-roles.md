# Feature Spec: Login and Role-Based Dashboard Access

## Goal

Provide secure sign-in and role-based access to simple dashboards for Admin, Staff, and Member users in the Gym Management System.

## Scope

- Use Laravel authentication with the local MySQL database for this rebuild.
- Support the roles `Admin`, `Staff`, and `Member`.
- Provide a simple dashboard page for each role so access can be verified.
- Use the application’s black-based dark theme for the sign-in and dashboard pages.

## Acceptance Criteria

1. **Role-specific sign-in and dashboards**
   - Given an active Admin, Staff, or Member account with valid credentials,
   - when the user signs in,
   - then the user is authenticated and redirected to that role’s dashboard.

2. **Unauthenticated dashboard protection**
   - Given a signed-out visitor,
   - when the visitor opens any role-specific dashboard URL,
   - then the visitor is redirected to the login page.

3. **Role-based authorization**
   - Given an authenticated Member,
   - when the Member opens a Staff or Admin dashboard URL,
   - then the application returns an HTTP 403 Forbidden response.

4. **Deactivated account protection**
   - Given a deactivated Admin, Staff, or Member account,
   - when the account attempts to sign in with otherwise valid credentials,
   - then sign-in is rejected and the account is not authenticated.

## Verification Notes

The implementation should include simple, clearly labeled Admin, Staff, and Member dashboard pages, plus test data or a seeding approach that makes each acceptance criterion easy to verify locally.
