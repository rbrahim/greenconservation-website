<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/app/bootstrap.php';

function cms_header(string $title, string $active = ''): void
{
    $titleSafe = gc_escape($title);
    $newClass = $active === 'new' ? ' class="active"' : '';
    $allClass = $active === 'all' ? ' class="active"' : '';
    $trashClass = $active === 'trash' ? ' class="active"' : '';
    $usersLink = gc_current_user_is_admin() ? '<a' . ($active === 'users' ? ' class="active"' : '') . ' href="/cms/users.php"><span>◇</span> Users</a>' : '';
    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="robots" content="noindex,nofollow"><title>' . $titleSafe . ' | GCF CMS</title><link rel="stylesheet" href="/cms/assets/cms.css"><link rel="stylesheet" href="/cms/assets/users.css"><link rel="stylesheet" href="/cms/assets/actions.css"></head><body><div class="cms-shell"><aside class="cms-sidebar"><a class="cms-brand" href="/cms/"><img src="/assets/images/logo-banner-transparent.png" alt="Green Conservation Foundation"><span>Submission CMS</span></a><nav><a' . $newClass . ' href="/cms/?status=new"><span>●</span> Inbox</a><a' . $allClass . ' href="/cms/"><span>≡</span> All submissions</a><a' . $trashClass . ' href="/cms/?view=trash"><span>⌫</span> Trash</a>' . $usersLink . '<a href="/" target="_blank"><span>↗</span> View website</a></nav><div class="cms-sidebar-foot"><span>Signed in as</span><strong>' . gc_escape((string) ($_SESSION['admin_display_name'] ?? $_SESSION['admin_username'] ?? 'Admin')) . '</strong><a href="/cms/logout.php">Sign out</a></div></aside><main class="cms-main"><header class="cms-topbar"><button class="cms-menu" type="button" aria-label="Toggle menu">Menu</button><div><span>Green Conservation Foundation</span><strong>' . $titleSafe . '</strong></div></header><div class="cms-content">';
}

function cms_footer(): void
{
    echo '</div></main></div><script>document.querySelector(".cms-menu")?.addEventListener("click",()=>document.body.classList.toggle("menu-open"));</script></body></html>';
}

function cms_status_badge(string $status): string
{
    return '<span class="badge badge-' . gc_escape($status) . '">' . gc_escape(ucfirst($status)) . '</span>';
}
