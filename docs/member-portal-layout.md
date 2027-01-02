# YBC Member Portal layout

The member route group now uses the shared `MemberLayout` and `MemberPortalLayout` for authenticated pages. The shell keeps existing API calls, Sanctum authentication, role checks, member ownership checks and page routes intact.

## Shared shell

- Desktop sidebar is 280px with a dark navy surface, independently scrolling navigation and a fixed user/sign-out footer.
- The sidebar uses the existing branding provider and official logo URL when available, with a 56px gold-bordered fallback mark and non-overlapping YBC Member Portal text.
- Navigation groups are collapsible; the desktop sidebar can be collapsed to an icon rail and mobile navigation is a drawer with Escape handling, focus on close, and body scroll locking.
- The topbar is 76px, sticky, includes authorized-content search, language selection, notifications, profile actions and light/dark/system theme controls.
- Content is constrained to a responsive 1480px container with `min-w-0`, mobile bottom navigation and no horizontal page overflow.

## Shared UI primitives

`components/member-portal-ui.tsx` provides `MemberPageHeader`, `MemberCard`, `MemberSection`, `MemberStatusBadge`, `MemberEmptyState`, `MemberErrorState`, `MemberLoadingSkeleton`, `MemberAvatar`, `MemberActionButton`, and `MemberDataTable`. Existing member page headers in the core portal components now use the shared header.

## Authorization and family access

Unauthenticated member routes now redirect to `/member/login`. The backend remains authoritative: `MemberPortalController` requires an active account with a `church_member` or `fellowship_leader` role, then resolves the explicitly active `member_account_links` identity (with the documented legacy fallback). Family data is still returned only through the authenticated member resolver; the redesign does not bypass the `Active member portal access is required` or member-link authorization errors.

The portal shell does not fabricate data. Loading, empty, error and permission messages continue to come from each page's existing API state handling.
