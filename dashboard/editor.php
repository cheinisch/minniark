<?php
  // One editor for every kind of page: pages, blog posts, blog, map and timeline
  require_once( __DIR__ . "/../functions/function_backend.php");
  security_checklogin();
  require_once __DIR__ . "/layout/folder_field.php";

  $pages = page_tree();
  $edit = isset($_GET['edit']) ? (string) $_GET['edit'] : null;

  if ($edit !== null && !isset($pages[$edit])) {
    header('Location: new-pages.php');
    exit;
  }

  $blog = blog_route($pages);
  $parent = (string) ($_GET['parent'] ?? '');
  $page = $edit !== null ? $pages[$edit] : [
    'title' => '', 'content' => '', 'slug' => '', 'template' => '', 'order' => null, 'cover' => '',
    'parent' => isset($pages[$parent]) ? $parent : '', 'is_published' => false, 'publish_enabled' => false,
  ];
  $isSystem = $edit !== null && system_url($page) !== null;
  $isPost = $blog !== null && $page['parent'] === $blog;
  $heading = languageString($edit !== null ? 'general.edit' : ($isPost ? 'page.new_post' : 'page.add_page'));
?>

<!doctype html>
<html lang="<?php echo get_language(); ?>">
	<head>
		<meta charset="UTF-8" />
		<meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title><?php echo htmlspecialchars($heading . ($page['title'] !== '' ? ': ' . $page['title'] : '')); ?> - <?php echo get_sitename(); ?></title>
		<script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script>
		<!--<script src="https://cdn.jsdelivr.net/npm/@tailwindplus/elements@1" type="module"></script>-->
	  <link rel="stylesheet" href="css/md-editor.css">
		<script src="js/md-editor.js"></script>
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
							<a href="new-pages.php"
								class="inline-flex items-center justify-start mx-2 py-2 border-b-2 border-gray-800 dark:border-gray-400 rounded-none
										no-underline text-base font-normal leading-tight appearance-none">
								<?php echo languageString('nav.pages'); ?>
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
					<a href="new-pages.php"
						class="inline-flex items-center py-2 border-b-2 border-gray-800 dark:border-gray-400 rounded-none
								no-underline text-base font-normal leading-tight appearance-none">
						<?php echo languageString('nav.pages'); ?>
					</a>
					</nav>
				</div>
			</div>
			<main class="py-10 bg-white dark:bg-black">
				<div class="px-4 sm:px-6 lg:px-8 text-black dark:text-white">
					<?php
						$label = fn(string $key): string => htmlspecialchars(languageString($key));
						$e = fn($value): string => htmlspecialchars((string) $value);
						$field = 'mt-1 block w-full bg-white dark:bg-black px-3 py-2 text-sm rounded-sm border border-black/10 dark:border-white/10 focus:outline-2 focus:outline-cyan-600';
						$btn = 'text-xs px-3 py-2 rounded border border-black/10 hover:bg-black/5 dark:border-white/10 dark:hover:bg-white/10';
						$card = 'rounded-sm border border-black/10 dark:border-white/10 bg-white dark:bg-black/40 shadow-xs p-4 space-y-4';
						$current = $page['template'] === 'default' ? '' : (string) $page['template'];
						$layouts = array_unique(array_filter(array_merge(theme_page_layouts(), [$current])));
						$hasChildren = $edit !== null && in_array($edit, array_column($pages, 'parent'), true);
						$images = array_map('basename', glob(__DIR__ . '/../userdata/content/images/*.{jpg,jpeg,png,gif,webp,JPG,JPEG,PNG}', GLOB_BRACE) ?: []);
					?>
					<form id="editorForm" action="backend_api/editor_save.php" method="post">
						<input type="hidden" name="original" value="<?php echo $e($edit); ?>">
						<div class="mb-4 flex flex-wrap items-center gap-2">
							<h1 class="mr-auto text-lg font-semibold"><?php echo $e($heading); ?></h1>
							<a href="new-pages.php" class="<?php echo $btn; ?>"><?php echo $label('general.cancel'); ?></a>
							<?php if ($edit !== null): ?>
							<a href="<?php echo $e('..' . page_url($edit)); ?>" target="_blank" rel="noopener" class="<?php echo $btn; ?>"><?php echo $label('page.view'); ?></a>
							<?php if (!$isSystem && !$hasChildren): ?>
							<a href="<?php echo $e('backend_api/delete.php?from=new-pages&type=' . ($isPost ? 'essay' : 'page') . '&filename=' . rawurlencode($isPost ? basename($edit) : $edit)); ?>"
								onclick="return confirm(<?php echo $e(json_encode(languageString('page.delete_confirm'))); ?>)" class="<?php echo $btn; ?> text-red-500"><?php echo $label('general.delete'); ?></a>
							<?php endif; ?>
							<?php endif; ?>
							<button type="submit" class="text-xs px-3 py-2 rounded bg-cyan-600 hover:bg-cyan-500 text-white font-semibold"><?php echo $label('general.save'); ?></button>
						</div>

						<?php
							$pluginDirs = array_filter(glob(__DIR__ . '/../userdata/plugins/*', GLOB_ONLYDIR), fn($d) => is_file("$d/plugin.json") && is_file("$d/admin/post.json")
								&& is_file("$d/settings.json") && !empty(json_decode(file_get_contents("$d/settings.json"), true)['enabled']));
							$tabs = ['editor' => 'page.tab_editor', 'settings' => 'page.tab_settings', 'advanced' => 'page.tab_advanced'];
							if ($pluginDirs) $tabs['plugins'] = 'page.tab_plugins';
						?>
						<div role="tablist" class="mb-4 flex gap-1 border-b border-black/10 dark:border-white/10">
							<?php foreach ($tabs as $name => $key): ?>
							<button type="button" role="tab" id="tab-<?php echo $name; ?>" aria-controls="panel-<?php echo $name; ?>" aria-selected="<?php echo $name === 'editor' ? 'true' : 'false'; ?>"
								class="-mb-px border-b-2 border-transparent px-4 py-2 text-sm font-medium text-black/60 dark:text-gray-400 aria-selected:border-cyan-500 aria-selected:text-black dark:aria-selected:text-white"><?php echo $label($key); ?></button>
							<?php endforeach; ?>
						</div>
<div role="tabpanel" id="panel-editor" aria-labelledby="tab-editor" class="space-y-4">
<label class="block text-xs font-medium"><?php echo $label('general.title'); ?>
									<input type="text" name="title" id="title" required value="<?php echo $e($page['title']); ?>" class="<?php echo $field; ?>">
								</label>
								<div>
									<label for="content" class="block text-xs font-medium mb-1"><?php echo $label('page.content'); ?></label>
									<div data-md-editor data-images="backend_api/media_list.php" data-toolbar='["bold","italic","heading","|","quote","unordered-list","ordered-list","link","image","upload","|","preview","fullscreen"]'<?php if ($edit !== null): ?> data-base="<?php echo $e(page_image_url($edit, '')); ?>"<?php endif; ?>>
										<textarea name="content" id="content" rows="22" class="<?php echo $field; ?>"><?php echo $e($page['content']); ?></textarea>
									</div>
								</div>
<div id="pageMedia" data-page="<?php echo $e($edit ?? ''); ?>" data-upload="<?php echo $label('page.upload_image'); ?>" data-failed="<?php echo $label('page.upload_failed'); ?>" data-confirm="<?php echo $label('page.delete_image_confirm'); ?>">
									<section class="<?php echo $card; ?>">
										<h2 class="text-sm font-semibold"><?php echo $label('page.page_images'); ?></h2>
										<?php if ($edit === null): ?>
										<p class="text-sm text-black/60 dark:text-gray-400"><?php echo $label('page.page_images_save_first'); ?></p>
										<?php else: ?>
										<label id="pageDrop" class="block cursor-pointer rounded border border-dashed border-black/20 dark:border-white/20 p-4 text-center text-sm">
											<?php echo $label('page.page_images_drop'); ?>
											<input type="file" accept="image/jpeg,image/png,image/webp,image/gif" multiple class="sr-only">
										</label>
										<p id="pageImagesEmpty" class="text-sm text-black/60 dark:text-gray-400" hidden><?php echo $label('page.page_images_empty'); ?></p>
										<div id="pageImages" class="grid grid-cols-2 sm:grid-cols-4 lg:grid-cols-6 gap-3"></div>
										<template id="pageImageTemplate">
											<figure class="space-y-1 text-xs">
												<img src="" alt="" loading="lazy" class="w-full aspect-square object-cover rounded border border-black/10 dark:border-white/10">
												<figcaption data-name class="truncate"></figcaption>
												<div class="flex flex-wrap gap-x-3">
													<button type="button" data-insert class="text-cyan-600"><?php echo $label('page.insert_image'); ?></button>
													<button type="button" data-delete class="text-red-600"><?php echo $label('page.delete_image'); ?></button>
												</div>
											</figure>
										</template>
										<?php endif; ?>
									</section>
								</div>
</div>
<div role="tabpanel" id="panel-settings" aria-labelledby="tab-settings" class="max-w-3xl space-y-4" hidden>
<section class="<?php echo $card; ?>">
									<label class="flex items-center gap-2 text-sm">
										<input type="checkbox" name="is_published" value="true" class="size-4 accent-cyan-600" <?php echo $page['publish_enabled'] ? 'checked' : ''; ?>>
										<?php echo $label('general.published'); ?>
									</label>
									<label class="block text-xs font-medium"><?php echo $label('page.post_date'); ?>
										<input type="date" name="date" value="<?php echo $e($page['date'] ?? ''); ?>" class="<?php echo $field; ?>">
									</label>
									<label class="block text-xs font-medium"><?php echo $label('blog.settings.published-date'); ?>
										<input type="date" name="published_at" value="<?php echo $e($page['published_at'] ?? ''); ?>" class="<?php echo $field; ?>">
									</label>
									<label class="block text-xs font-medium"><?php echo $label('page.unpublish_date'); ?>
										<input type="date" name="unpublished_at" value="<?php echo $e($page['unpublished_at'] ?? ''); ?>" class="<?php echo $field; ?>">
									</label>
									<label class="block text-xs font-medium"><?php echo $label('general.tags'); ?>
										<input type="text" name="tags" placeholder="tag1, tag2" value="<?php echo $e(implode(', ', (array) ($page['tags'] ?? []))); ?>" class="<?php echo $field; ?>">
									</label>
								</section>
<section class="<?php echo $card; ?>">
<label class="block text-xs font-medium"><?php echo $label('page.layout'); ?>
										<?php if ($isSystem): ?>
										<input type="text" value="<?php echo $e($current); ?>" disabled class="<?php echo $field; ?> opacity-60">
										<?php else: ?>
										<select name="template" class="<?php echo $field; ?>">
											<option value=""><?php echo $label('page.layout_default'); ?></option>
											<?php foreach ($layouts as $layout): ?>
											<option value="<?php echo $e($layout); ?>" <?php echo $layout === $current ? 'selected' : ''; ?>><?php echo $e($layout); ?></option>
											<?php endforeach; ?>
										</select>
										<?php endif; ?>
									</label>
</section>
<?php // fields of the theme blueprints; editor.js shows the set matching the selected layout
									$activeBlueprint = blueprint_layout($current, $isPost);
									foreach (theme_blueprints() as $layout => $blueprint): ?>
<fieldset class="<?php echo $card; ?>" data-blueprint="<?php echo $e($layout); ?>" data-default-layout="<?php echo $isPost ? 'post' : 'page'; ?>" <?php echo $layout === $activeBlueprint ? '' : 'hidden disabled'; ?>>
									<legend class="text-sm font-semibold"><?php echo $e($blueprint['title']); ?></legend>
									<?php foreach ($blueprint['fields'] as $key => $f):
										$name = "blueprint[$layout][$key]";
										$value = $page[$key] ?? $f['default'] ?? ''; ?>
									<div class="text-xs font-medium">
										<?php if ($f['type'] === 'folder'): folder_field($name, $f, (string) $value); ?>
										<?php elseif ($f['type'] === 'image'): image_field($name, $f, (string) $value); ?>
										<?php elseif ($f['type'] === 'images'): images_field($name, $f, (array) $value); ?>
										<?php elseif ($f['type'] === 'checkbox'): ?>
										<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="<?php echo $e($name); ?>" value="true" class="size-4 accent-cyan-600" <?php echo $value ? 'checked' : ''; ?>><?php echo $e($f['label']); ?></label>
										<?php elseif ($f['type'] === 'checkboxes'): ?>
										<div class="mb-1"><?php echo $e($f['label']); ?></div>
										<?php foreach ((array) ($f['options'] ?? []) as $option => $text): ?>
										<label class="mr-4 inline-flex items-center gap-1 font-normal"><input type="checkbox" name="<?php echo $e($name); ?>[]" value="<?php echo $e($option); ?>" class="size-4 accent-cyan-600" <?php echo in_array((string) $option, array_map('strval', (array) $value), true) ? 'checked' : ''; ?>><?php echo $e($text); ?></label>
										<?php endforeach; ?>
										<?php else: ?>
										<label class="block"><?php echo $e($f['label']); ?>
											<?php if ($f['type'] === 'textarea'): ?>
											<textarea name="<?php echo $e($name); ?>" rows="3" class="<?php echo $field; ?>"><?php echo $e($value); ?></textarea>
											<?php elseif ($f['type'] === 'select'): ?>
											<select name="<?php echo $e($name); ?>" class="<?php echo $field; ?>">
												<?php foreach ((array) ($f['options'] ?? []) as $option => $text): ?>
												<option value="<?php echo $e($option); ?>" <?php echo (string) $option === (string) $value ? 'selected' : ''; ?>><?php echo $e($text); ?></option>
												<?php endforeach; ?>
											</select>
											<?php else: ?>
											<input type="<?php echo $f['type'] === 'number' ? 'number' : 'text'; ?>" <?php echo $f['type'] === 'number' ? 'step="any"' : ''; ?> name="<?php echo $e($name); ?>" value="<?php echo $e($value); ?>" class="<?php echo $field; ?>">
											<?php endif; ?>
										</label>
										<?php endif; ?>
										<?php if (!empty($f['help'])): ?><span class="mt-1 block font-normal text-black/60 dark:text-gray-400"><?php echo $e($f['help']); ?></span><?php endif; ?>
									</div>
									<?php endforeach; ?>
</fieldset>
<?php endforeach; ?>
<section class="<?php echo $card; ?>">
									<div class="text-xs font-medium"><?php echo $label('page.heroimage'); ?></div>
									<input type="hidden" name="cover" id="cover" value="<?php echo $e($page['cover']); ?>">
									<img id="coverPreview" src="<?php echo $e(get_cached_image_dashboard($page['cover'], 'M')); ?>" alt="" class="w-full h-40 object-cover rounded border border-black/10 dark:border-white/10">
									<div class="flex flex-wrap gap-2">
										<button type="button" id="chooseCover" class="<?php echo $btn; ?>"><?php echo $label('page.select-heroimage'); ?></button>
										<button type="button" id="removeCover" class="<?php echo $btn; ?>"><?php echo $label('page.remove-heroimage'); ?></button>
									</div>
								</section>
</div>
<div role="tabpanel" id="panel-advanced" aria-labelledby="tab-advanced" class="max-w-3xl space-y-4" hidden>
<section class="<?php echo $card; ?>">
<div class="text-xs font-medium">
										<label for="slug"><?php echo $label('page.foldername'); ?></label>
										<div class="flex items-stretch gap-2">
											<input type="text" name="slug" id="slug" value="<?php echo $e($edit !== null ? basename($edit) : ''); ?>" class="<?php echo $field; ?>">
											<button type="button" id="syncSlug" title="<?php echo $label('page.foldername_sync'); ?>" aria-label="<?php echo $label('page.foldername_sync'); ?>" class="<?php echo $btn; ?> mt-1 shrink-0">⟳</button>
										</div>
									</div>
<label class="block text-xs font-medium"><?php echo $label('page.parent'); ?>
										<select name="parent" class="<?php echo $field; ?>">
											<option value=""><?php echo $label('page.no_parent'); ?></option>
											<?php foreach ($pages as $option):
												// a page cannot move below itself, and posts have no subpages
												if ($edit !== null && ($option['slug'] === $edit || str_starts_with($option['slug'], $edit . '/'))) continue;
												if ($blog !== null && $option['parent'] === $blog) continue; ?>
											<option value="<?php echo $e($option['slug']); ?>" <?php echo $option['slug'] === $page['parent'] ? 'selected' : ''; ?>><?php echo str_repeat('— ', $option['depth']) . $e($option['title']); ?></option>
											<?php endforeach; ?>
										</select>
									</label>
<label class="block text-xs font-medium"><?php echo $label('page.order'); ?>
										<input type="number" name="order" min="0" step="1" value="<?php echo $e($page['order']); ?>" class="<?php echo $field; ?>">
										<span class="mt-1 block font-normal text-black/60 dark:text-gray-400"><?php echo $label('page.order_hint'); ?></span>
									</label>
</section>
</div>
<?php if ($pluginDirs): ?>
<div role="tabpanel" id="panel-plugins" aria-labelledby="tab-plugins" class="max-w-3xl space-y-4" hidden>
<?php foreach ($pluginDirs as $pluginDir):
									$pluginName = json_decode(file_get_contents("$pluginDir/plugin.json"), true)['name'] ?? basename($pluginDir); ?>
								<section class="<?php echo $card; ?>">
									<h2 class="text-sm font-semibold"><?php echo $e($pluginName); ?></h2>
									<?php foreach (json_decode(file_get_contents("$pluginDir/admin/post.json"), true)['fields'] ?? [] as $f):
										$key = $f['key']; $type = $f['type'] ?? 'text'; ?>
									<label class="block text-xs font-medium"><?php echo $e($f['label'] ?? $key); ?>
										<?php if ($type === 'toggle'): ?>
										<input type="checkbox" name="<?php echo $e($key); ?>" value="true" class="ml-2 size-4 accent-cyan-600" <?php echo !empty($page[$key]) ? 'checked' : ''; ?>>
										<?php else: ?>
										<input type="<?php echo $e($type); ?>" name="<?php echo $e($key); ?>" value="<?php echo $e($page[$key] ?? ''); ?>" class="<?php echo $field; ?>">
										<?php endif; ?>
									</label>
									<?php endforeach; ?>
								</section>
								<?php endforeach; ?>
</div>
<?php endif; ?>
					</form>

					<dialog id="uploadDialog" class="m-auto w-full max-w-md rounded-lg p-4 space-y-4 bg-white dark:bg-black text-black dark:text-white border border-black/10 dark:border-white/10">
						<h2 class="text-sm font-semibold"><?php echo $label('page.upload_image'); ?></h2>
						<input type="file" id="uploadFile" accept="image/jpeg,image/png,image/webp,image/gif" multiple required class="block w-full text-sm">
						<div class="flex flex-wrap gap-2">
							<?php if ($edit !== null): ?>
							<button type="button" data-target="page" class="<?php echo $btn; ?>"><?php echo $label('page.upload_to_page'); ?></button>
							<?php endif; ?>
							<button type="button" data-target="library" class="<?php echo $btn; ?>"><?php echo $label('page.upload_to_library'); ?></button>
						</div>
						<?php if ($edit === null): ?><p class="text-xs text-black/60 dark:text-gray-400"><?php echo $label('page.page_images_save_first'); ?></p><?php endif; ?>
						<form method="dialog" class="text-right"><button class="<?php echo $btn; ?>"><?php echo $label('general.close'); ?></button></form>
					</dialog>

					<dialog id="coverDialog" class="m-auto w-full max-w-2xl rounded-lg p-4 bg-white dark:bg-black text-black dark:text-white border border-black/10 dark:border-white/10">
						<div class="grid grid-cols-2 md:grid-cols-3 gap-3 max-h-[60vh] overflow-y-auto">
							<?php foreach ($images as $image): ?>
							<button type="button" data-image="<?php echo $e($image); ?>"><img src="../userdata/content/images/<?php echo rawurlencode($image); ?>" alt="<?php echo $e($image); ?>" loading="lazy" class="w-full h-28 object-cover rounded"></button>
							<?php endforeach; ?>
						</div>
						<form method="dialog" class="mt-4 text-right"><button class="<?php echo $btn; ?>"><?php echo $label('general.close'); ?></button></form>
					</dialog>
				</div>
			</main>
		</div>
		<script src="js/tailwind.js"></script>
		<script src="js/editor.js"></script>
		<script src="js/page_media.js"></script>
		<script src="js/folder_picker.js"></script>
		<script src="js/profile_settings.js"></script>
	</body>
</html>
