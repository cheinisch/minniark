<?php

  require_once( __DIR__ . "/../functions/function_backend.php");
  security_checklogin();
?>

<!doctype html>
<html lang="<?php echo get_language(); ?>">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo languageString('nav.new_pages'); ?> - <?php echo get_sitename(); ?></title>
		<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
		<!--<script src="https://cdn.jsdelivr.net/npm/@tailwindplus/elements@1" type="module"></script>-->
	  <?php echo csrf_head(); ?>
	</head>
	<body class="bg-white dark:bg-black">
		<el-dialog>
			<dialog id="sidebar" class="backdrop:bg-transparent lg:hidden">
				<el-dialog-backdrop class="fixed inset-0 bg-white/80 dark:bg-black/80 transition-opacity duration-300 ease-linear data-closed:opacity-0"></el-dialog-backdrop>
				<div tabindex="0" class="fixed inset-0 flex focus:outline-none">
					<el-dialog-panel class="group/dialog-panel relative mr-16 flex w-full max-w-xs flex-1 transform transition duration-300 ease-in-out data-closed:-translate-x-full">
						<div class="absolute top-0 left-full flex w-16 justify-center pt-5 duration-300 ease-in-out group-data-closed/dialog-panel:opacity-0">
							<button type="button" command="close" commandfor="sidebar" class="-m-2.5 p-2.5">
								<span class="sr-only">Close sidebar</span>
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6 text-black dark:text-white">
									<path d="M6 18 18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round" />
								</svg>
							</button>
						</div>
						<!-- Sidebar component, swap this element with another sidebar if you like -->
						<div class="relative flex grow flex-col gap-y-5 overflow-y-auto bg-white dark:bg-black px-6 pb-4 ring-1 ring-white/10 dark:before:pointer-events-none dark:before:absolute dark:before:inset-0 dark:before:bg-black/10">
							<div class="relative flex h-16 shrink-0 items-center">
								<img src="https://tailwindcss.com/plus-assets/img/logos/mark.svg?color=cyan&shade=500" alt="Your Company" class="h-8 w-auto" />
							</div>
							<nav class="relative flex flex-1 flex-col">
							</nav>
						</div>
					</el-dialog-panel>
				</div>
			</dialog>
		</el-dialog>
		<!-- Static sidebar for desktop -->
		<div class="hidden bg-white dark:bg-black ring-1 ring-black/10 dark:ring-white/10 lg:fixed lg:inset-y-0 lg:z-50 lg:flex lg:w-72 lg:flex-col">
			<!-- Sidebar component, swap this element with another sidebar if you like -->
			<div class="flex grow flex-col gap-y-5 overflow-y-auto bg-white dark:bg-black/10 px-6 pb-4">
				<div class="flex h-16 shrink-0 items-center">
					<img src="https://tailwindcss.com/plus-assets/img/logos/mark.svg?color=cyan&shade=500" alt="Your Company" class="h-8 w-auto" />
				</div>
				<nav class="flex flex-1 flex-col">
				</nav>
			</div>
		</div>
		<div class="lg:pl-72">
			<div class="sticky top-0 z-40 flex h-16 shrink-0 items-center gap-x-4 border-b border-black/10 dark:border-gray-200 bg-white px-4 shadow-xs sm:gap-x-6 sm:px-6 lg:px-8  dark:border-white/10 bg-white dark:bg-black">
				<button type="button" command="show-modal" commandfor="sidebar" class="-m-2.5 p-2.5 text-gray-700 hover:text-gray-900 lg:hidden dark:text-gray-400 dark:hover:text-white">
					<span class="sr-only">Open sidebar</span>
					<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6">
						<path d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" stroke-linecap="round" stroke-linejoin="round" />
					</svg>
				</button>
				<!-- Separator -->
				<div aria-hidden="true" class="h-6 w-px bg-black/10 lg:hidden dark:bg-white/10"></div>
				<div class="flex flex-1 gap-x-4 self-stretch lg:gap-x-6 text-black dark:text-white">
					<div class="grid flex-1 grid-cols-1">
						<div class="hidden md:flex justify-start gap-2">
						    <a href="dashboard.php"
								class="inline-flex items-center justify-start mx-2 py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
										no-underline text-base font-normal leading-tight appearance-none">
								<?php echo languageString('nav.dashboard'); ?>
							</a>
							<a href="media.php"
								class="inline-flex items-center justify-start mx-2 py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
										no-underline text-base font-normal leading-tight appearance-none">
								<?php echo languageString('nav.images'); ?>
							</a>
							<a href="blog.php"
								class="inline-flex items-center justify-start mx-2 py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
										no-underline text-base font-normal leading-tight appearance-none">
								<?php echo languageString('nav.blogposts'); ?>
							</a>
							<a href="pages.php"
								class="inline-flex items-center justify-start mx-2 py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
										no-underline text-base font-normal leading-tight appearance-none">
								<?php echo languageString('nav.pages'); ?>
							</a>
							<a href="new-pages.php"
								class="inline-flex items-center justify-start mx-2 py-2 border-b-2 border-gray-800 dark:border-gray-400 rounded-none
										no-underline text-base font-normal leading-tight appearance-none">
								<?php echo languageString('nav.new_pages'); ?>
							</a>
						</div>
					</div>
					<div class="flex items-center gap-x-4 lg:gap-x-6">
						<button type="button" class="-m-2.5 p-2.5 text-gray-800 hover:text-gray-500 dark:text-gray-400 dark:hover:text-gray-300">
							<span class="sr-only">View notifications</span>
							<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" data-slot="icon" aria-hidden="true" class="size-6">
								<path d="M14.857 17.082a23.848 23.848 0 0 0 5.454-1.31A8.967 8.967 0 0 1 18 9.75V9A6 6 0 0 0 6 9v.75a8.967 8.967 0 0 1-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 0 1-5.714 0m5.714 0a3 3 0 1 1-5.714 0" stroke-linecap="round" stroke-linejoin="round" />
							</svg>
						</button>
						<!-- Separator -->
						<div aria-hidden="true" class="hidden lg:block lg:h-6 lg:w-px lg:bg-white dark:bg-black/10 dark:lg:bg-gray-100/10"></div>
						<!-- Profile dropdown -->
						
						<div data-dropdown class="relative">
							<button type="button" class="relative flex items-center"
									aria-haspopup="menu" aria-expanded="false" data-trigger>
								<span class="absolute -inset-1.5"></span>
								<span class="sr-only">Open user menu</span>
								<img src="<?php echo get_userimage($_SESSION['username']); ?>" alt=""
									class="size-8 rounded-full bg-gray-50 outline -outline-offset-1 outline-black/5 dark:bg-gray-800 dark:outline-white/10" />
								<span class="hidden lg:flex lg:items-center">
								<span aria-hidden="true" class="ml-4 text-sm/6 font-semibold text-gray-900 dark:text-white">
									<?php echo $_SESSION['username']; ?>
								</span>
								<svg viewBox="0 0 20 20" fill="currentColor" data-slot="icon" aria-hidden="true"
									class="ml-2 size-5 text-gray-400 dark:text-gray-500">
									<path d="M5.22 8.22a.75.75 0 0 1 1.06 0L10 11.94l3.72-3.72a.75.75 0 1 1 1.06 1.06l-4.25 4.25a.75.75 0 0 1-1.06 0L5.22 9.28a.75.75 0 0 1 0-1.06Z" clip-rule="evenodd" fill-rule="evenodd" />
								</svg>
								</span>
							</button>

							<!-- WICHTIG: kein popover/anchor; stattdessen hidden + role -->
							<div data-menu hidden role="menu" aria-labelledby=""
								class="w-32 origin-top-right rounded-md py-2 shadow-lg outline outline-gray-900/5 transition transition-discrete
										[--anchor-gap:--spacing(2.5)]
										data-closed:scale-95 data-closed:transform data-closed:opacity-0
										data-enter:duration-100 data-enter:ease-out data-leave:duration-75 data-leave:ease-in
										bg-white dark:bg-black dark:shadow-none dark:-outline-offset-1 dark:outline-white/10">

								<a href="dashboard-personal.php"
								class="block px-3 py-1 text-sm/6 text-gray-900 hover:bg-gray-50 focus:outline-hidden dark:text-white dark:hover:bg-white/5"
								role="menuitem">
								<?php echo languageString('nav.your_profile'); ?>
								</a>
								<a href="login.php?logout=true"
								class="block px-3 py-1 text-sm/6 text-gray-900 hover:bg-gray-50 focus:outline-hidden dark:text-white dark:hover:bg-white/5"
								role="menuitem">
								<?php echo languageString('nav.sign_out'); ?>
								</a>
							</div>
							</div>

					</div>
				</div>
			</div>
			<!-- Zweite Leiste: nur auf sm sichtbar -->
			<div class="sm:block md:hidden border-b border-gray-600 dark:border-gray-200 bg-white bg-white dark:bg-black dark:border-black dark:border-white/10">
				<div class="px-4 sm:px-6 lg:px-8 text-black dark:text-white">
					<nav class="flex gap-2 justify-center">
					<a href="dashboard.php"
						class="inline-flex items-center py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
								no-underline text-base font-normal leading-tight appearance-none">
						<?php echo languageString('nav.dashboard'); ?>
					</a>
					<a href="media.php"
						class="inline-flex items-center py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
								no-underline text-base font-normal leading-tight appearance-none">
						<?php echo languageString('nav.images'); ?>
					</a>
					<a href="blog.php"
						class="inline-flex items-center py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
								no-underline text-base font-normal leading-tight appearance-none">
						<?php echo languageString('nav.blogposts'); ?>
					</a>
					<a href="pages.php"
						class="inline-flex items-center py-2 border-b border-gray-800 dark:border-gray-400 rounded-none
								no-underline text-base font-normal leading-tight appearance-none">
						<?php echo languageString('nav.pages'); ?>
					</a>
					<a href="new-pages.php"
						class="inline-flex items-center py-2 border-b-2 border-gray-800 dark:border-gray-400 rounded-none
								no-underline text-base font-normal leading-tight appearance-none">
						<?php echo languageString('nav.new_pages'); ?>
					</a>
					</nav>
				</div>
			</div>
			<main class="py-10 bg-white dark:bg-black">
				<div class="px-4 sm:px-6 lg:px-8 text-black dark:text-white">
					<?php
						$tree = page_tree();
						$blog = blog_route($tree);
						$parents = array_filter(array_column($tree, 'parent'));
						$btn = 'text-xs px-3 py-1.5 rounded border border-black/10 hover:bg-black/5 dark:border-white/10 dark:hover:bg-white/10';
						$act = 'size-8 flex items-center justify-center rounded border border-black/10 hover:bg-black/5 dark:border-white/10 dark:hover:bg-white/10';
						$icon = fn(string $path): string => '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" class="size-4" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="' . $path . '"/></svg>';
						$label = fn(string $key): string => htmlspecialchars(languageString($key));
					?>
					<div class="mb-4 flex flex-wrap items-center gap-2">
						<h1 class="mr-auto text-lg font-semibold"><?php echo $label('nav.new_pages'); ?></h1>
						<button type="button" id="expandAll" class="<?php echo $btn; ?>"><?php echo $label('page.expand_all'); ?></button>
						<button type="button" id="collapseAll" class="<?php echo $btn; ?>"><?php echo $label('page.collapse_all'); ?></button>
						<a href="blog-detail.php?post=new" class="<?php echo $btn; ?>"><?php echo $label('page.new_post'); ?></a>
						<a href="page-detail.php?post=new" class="text-xs px-3 py-1.5 rounded bg-cyan-600 hover:bg-cyan-500 text-white font-semibold">+ <?php echo $label('page.add_page'); ?></a>
					</div>
					<input type="search" id="pageSearch" aria-label="<?php echo $label('page.search'); ?>" placeholder="<?php echo $label('page.search'); ?>"
						class="mb-4 w-full bg-white dark:bg-black px-3 py-2 text-sm rounded-sm border border-black/10 dark:border-white/10">
					<section class="rounded-sm border border-black/10 dark:border-white/10 bg-white dark:bg-black/40 shadow-xs">
						<ul id="pageTree" class="divide-y divide-black/10 dark:divide-white/10">
						<?php foreach ($tree as $page):
							$route = $page['slug'];
							$isPost = $blog !== null && $page['parent'] === $blog;
							$isBlog = $route === $blog;
							$hasChildren = in_array($route, $parents, true);
							$edit = $isPost ? 'blog-detail.php?edit=' . rawurlencode(basename($route)) : 'page-detail.php?edit=' . rawurlencode($route);
							$child = $isBlog ? 'blog-detail.php?post=new' : 'page-detail.php?post=new&parent=' . rawurlencode($route);
							$delete = 'backend_api/delete.php?from=new-pages&type=' . ($isPost ? 'essay' : 'page') . '&filename=' . rawurlencode($isPost ? basename($route) : $route);
							$state = $label($page['is_published'] ? 'general.published' : 'page.draft');
							$type = $isPost ? 'post' : ($page['template'] !== '' ? $page['template'] : 'default');
						?>
							<li class="flex items-center gap-3 py-2 pr-3" style="padding-left: <?php echo 0.75 + 2 * $page['depth']; ?>rem"
								data-route="<?php echo htmlspecialchars($route); ?>" data-parent="<?php echo htmlspecialchars($page['parent']); ?>"
								data-text="<?php echo htmlspecialchars(mb_strtolower($page['title'] . ' ' . $route)); ?>">
								<?php if ($hasChildren): ?>
								<button type="button" data-toggle aria-expanded="true" aria-label="<?php echo htmlspecialchars($page['title']); ?>" class="w-5 shrink-0 text-gray-400">▾</button>
								<?php else: ?>
								<span class="w-5 shrink-0"></span>
								<?php endif; ?>
								<span class="size-2.5 shrink-0 rounded-full <?php echo $page['is_published'] ? 'bg-emerald-400' : 'bg-gray-500'; ?>" role="img" aria-label="<?php echo $state; ?>" title="<?php echo $state; ?>"></span>
								<div class="flex-1 min-w-0">
									<a href="<?php echo htmlspecialchars($edit); ?>" class="block truncate text-sm font-semibold hover:underline"><?php echo htmlspecialchars($page['title']); ?></a>
									<div class="truncate text-xs text-black/60 dark:text-gray-400"><?php echo htmlspecialchars(page_url($route)); ?></div>
								</div>
								<span class="hidden sm:inline rounded-full px-2 py-0.5 text-xs bg-cyan-600/20 text-cyan-700 dark:text-cyan-300"><?php echo htmlspecialchars($type); ?></span>
								<div class="flex shrink-0 gap-1">
									<a href="<?php echo htmlspecialchars('..' . page_url($route)); ?>" target="_blank" rel="noopener" class="<?php echo $act; ?>" title="<?php echo $label('page.view'); ?>" aria-label="<?php echo $label('page.view'); ?>"><?php echo $icon('M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12zm10 3a3 3 0 100-6 3 3 0 000 6z'); ?></a>
									<?php if (!$isPost): ?>
									<a href="<?php echo htmlspecialchars($child); ?>" class="<?php echo $act; ?>" title="<?php echo $label($isBlog ? 'page.new_post' : 'page.add_child'); ?>" aria-label="<?php echo $label($isBlog ? 'page.new_post' : 'page.add_child'); ?>"><?php echo $icon('M12 5v14M5 12h14'); ?></a>
									<?php else: ?>
									<span class="size-8"></span>
									<?php endif; ?>
									<a href="<?php echo htmlspecialchars($edit); ?>" class="<?php echo $act; ?>" title="<?php echo $label('general.edit'); ?>" aria-label="<?php echo $label('general.edit'); ?>"><?php echo $icon('M4 20h4L19 9l-4-4L4 16v4z'); ?></a>
									<?php if (system_url($page) === null && !$hasChildren): ?>
									<a href="<?php echo htmlspecialchars($delete); ?>" onclick="return confirm(<?php echo htmlspecialchars(json_encode(languageString('page.delete_confirm'))); ?>)" class="<?php echo $act; ?> text-red-500" title="<?php echo $label('general.delete'); ?>" aria-label="<?php echo $label('general.delete'); ?>"><?php echo $icon('M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13'); ?></a>
									<?php else: ?>
									<span class="<?php echo $act; ?> opacity-25" aria-hidden="true"><?php echo $icon('M5 7h14M9 7V4h6v3M7 7l1 13h8l1-13'); ?></span>
									<?php endif; ?>
								</div>
							</li>
						<?php endforeach; ?>
						</ul>
					</section>
				</div>
			</main>
		</div>
		<script src="js/tailwind.js"></script>
		<script src="js/page_tree.js"></script>
		<script src="js/profile_settings.js"></script>
	</body>
</html>
