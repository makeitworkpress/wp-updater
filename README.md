# wp-updater
The WP Updater scripts allows to updates themes or plugins from external sources such as GitHub. Currently, GitHub repositories, GitLab.com repositories and custom sources that return update information as JSON (see [Custom sources](#custom-sources)) are supported. Self-hosted GitLab instances are treated as custom sources.
WP Updater is maintained by [Make it WorkPress](https://makeitwork.press/scripts/wp-updater/).

## Requirements
* PHP 7.1 or higher.
* WordPress, with the theme or plugin to update installed in its own folder within ``wp-content/themes`` or ``wp-content/plugins``.

## Usage
You can include the WP Updater script in your theme or plugin, and required all the included classes manually or use a PHP autoloader. You can read more about autoloading in [the readme of wp-autoload](https://github.com/makeitworkpress/wp-autoload).

The classes use the namespace ``MakeitWorkPress\WP_Updater`` and are located in the ``src`` folder: ``Boot.php``, ``Updater.php``, ``Theme-Updater.php`` and ``Plugin-Updater.php``.
Note that the files of the ``Theme_Updater`` and ``Plugin_Updater`` classes use a dash instead of an underscore. A custom autoloader therefore has to convert
underscores in class names to dashes, or the files have to be required manually. When installed through composer, the package uses a classmap, so composer's
``vendor/autoload.php`` loads all classes. ``Updater.php`` should be loaded before
``Theme-Updater.php`` and ``Plugin-Updater.php``, as both classes extend the ``Updater`` class.


### Installation
After you have correctly included all WP Updater script files or used an autoloader, the updater can be initialized. 

For plugins:
```php
    $updater = MakeitWorkPress\WP_Updater\Boot::instance();
    $updater->add(['type' => 'plugin', 'source' => 'https://github.com/yourname/plugin-on-github']);
```

And for themes:
```php
    $updater = MakeitWorkPress\WP_Updater\Boot::instance();
    $updater->add(['type' => 'theme', 'source' => 'https://github.com/yourname/theme-on-github']);
```

There are few things that should be noted:
* Because the updater is placed within a theme or plugin itself, it only functions when this given theme or plugin is active.
* For plugins, the updater detects the plugin from the file that calls ``add()``. Call ``add()`` from a file inside the folder of your plugin, such as the main plugin file.
The plugin should live in its own folder, for example ``plugin-name/plugin-name.php``; single file plugins are not supported. The name of the main plugin file (without ``.php``) is used as the slug of the plugin.
* For themes, the updater updates the theme from which it is added: if ``add()`` is called from a file within the active child theme, the child theme is updated,
otherwise the parent theme (the template). Use the ``theme`` configuration to set the theme folder explicitly. The current version is read from the ``Version`` header of the theme, and for plugins from the ``Version`` header of the main plugin file.
* The updater works in the admin, but also during cron and WP-CLI, so automatic updates are installed in the right folder as well.
* SSL verification is enforced for requests to the hosts of the registered updaters only. Failed update checks are cached for at most an hour, to prevent hitting rate limits. 
* Update checks are cached in a transient (prefixed with ``wp_updater_``). This transient is cleared when WordPress deletes its update transients and when you click "Check again" on the updates screen (``update-core.php?force-check=1``).
* If the configuration is invalid, for example if the ``source`` is missing or the ``type`` is not ``theme`` or ``plugin``, ``add()`` returns ``false``, an error notice is displayed in the admin and a ``_doing_it_wrong`` notice is triggered.
A GitHub source that does not contain both an owner and a repository also displays an error notice in the admin.

### Private repositories
Private GitHub repositories are supported by supplying a read-only access token, such as a fine-grained personal access
token with read access to the repository contents. The token may be passed in the source url itself:

```php
    $updater = MakeitWorkPress\WP_Updater\Boot::instance();
    $updater->add(['type' => 'plugin', 'source' => 'https://your-token@github.com/yourname/private-plugin']);
```

Both ``https://your-token@github.com/yourname/private-plugin``, ``https://yourname:your-token@github.com/yourname/private-plugin``
and ``https://github.com/yourname/private-plugin?access_token=your-token`` are recognized. Besides ``access_token``, the query arguments ``token`` and
``private_token`` are recognized as well. A token passed through the ``token`` configuration takes precedence over a token in the url.

Alternatively, and preferably, the token can be passed separately so it is kept out of the url that is displayed within the admin:

```php
    $updater = MakeitWorkPress\WP_Updater\Boot::instance();
    $updater->add([
        'type'      => 'plugin', 
        'source'    => 'https://github.com/yourname/private-plugin',
        'token'     => 'your-token'
    ]);
```

The token is added as an ``Authorization: Bearer`` header to the request that checks for new versions, as well as to the
download of the package itself. It is only ever sent to ``api.github.com``, ``github.com`` and ``codeload.github.com``,
and only for requests concerning the configured repository.

Private GitLab.com repositories work in the same way, for example with a project access token with the ``read_api`` scope. For GitLab, the token is
sent as a ``PRIVATE-TOKEN`` header, only to ``gitlab.com`` and only for api requests of the configured project. A token in the url may be passed as
``https://oauth2:your-token@gitlab.com/group/project``. Do not commit tokens to a public repository; read them from
``wp-config.php`` or an environment variable instead.

Tokens are only used for GitHub and GitLab sources. For [custom sources](#custom-sources), authorization can be added through the ``request`` configuration.

### Configurations
| Parameter | Type | Default | Description |
| --- | --- | --- | --- |
| ``cache`` | int | ``43200`` | The lifetime in seconds of the transient in which the update check is cached. A value of ``0`` disables caching. |
| ``request`` | array | ``['method' => 'GET']`` | Custom arguments for the remote request, as accepted by ``wp_remote_request``. For GitHub sources, the headers ``Accept: application/vnd.github+json`` and ``X-GitHub-Api-Version: 2022-11-28`` are added unless you set them yourself. |
| ``source`` | string | ``''`` | Required. The url of the repository to update from, such as ``https://github.com/owner/repository`` or ``https://gitlab.com/group/subgroup/repository`` (a ``.git`` suffix is allowed), or the url of a custom source. |
| ``theme`` | string | ``''`` | Optional, for themes only. The folder of the theme to update. By default, this is detected from the file that calls ``add()``. |
| ``token`` | string | ``''`` | An optional read-only access token, used for private repositories. |
| ``type`` | string | ``'theme'`` | The type to update, either ``theme`` or ``plugin``. |

### Custom sources
Any source which is not hosted on ``github.com`` is treated as a custom source. The updater requests the url of the source with the ``request`` arguments
and expects a JSON object as response, with the following properties:

| Property | Description |
| --- | --- |
| ``new_version`` | The latest available version, which is compared with the installed version using ``version_compare``. |
| ``package`` | The url to the zip file of the update. |
| ``url`` | The url with information about the theme or plugin. |

The ``slug``, ``plugin`` and ``theme`` properties of the response are always overwritten with those of the theme or plugin registered by the updater,
so a source can only provide updates for its own theme or plugin. A failed request, a response code other than ``200`` or an empty response is
treated as a failed update check.

```php
    $updater = MakeitWorkPress\WP_Updater\Boot::instance();
    $updater->add([
        'type'      => 'plugin',
        'source'    => 'https://updates.example.com/my-plugin.json',
        'request'   => ['method' => 'GET', 'headers' => ['X-License-Key' => 'your-license-key']]
    ]);
```

### Versions
Updates are resolved from the tags of the repository, so publishing a release (which creates a tag) is enough. Tags are
compared with ``version_compare`` and an optional ``v`` prefix is ignored, meaning that both ``1.10.2`` and ``v1.10.2``
are read as version ``1.10.2``.

Tags that do not start with a number are ignored, unless none of the tags starts with a number. The tags are retrieved from the GitHub or GitLab tags api,
following all pages up to 1000 tags. For GitHub, the zipball of the newest tag is used as the update package, and for GitLab the zip archive of the newest tag.
An update is offered when the installed version is lower than the newest tag.

### Public methods and properties

#### ``Boot``
| Method or property | Description |
| --- | --- |
| ``Boot::instance()`` | Returns the single instance of the ``Boot`` class, creating it on the first call. |
| ``Boot::add( array $config = [] )`` | Registers an updater for a theme or plugin. Returns the ``Theme_Updater`` or ``Plugin_Updater`` instance, or ``false`` if the configuration is invalid. |
| ``Boot::$updaters`` | An array with the registered updaters. |
| ``Boot::verify_SSL( $args, $url )`` | Callback for the ``http_request_args`` filter, which enables ``sslverify`` for requests to the hosts of the registered updaters. |
| ``Boot::source_selection( $source, $remote_source, $upgrader, $hook_extra )`` | Callback for the ``upgrader_source_selection`` filter, which renames the folder of a downloaded package to the folder of the registered theme or plugin. |

#### ``Theme_Updater`` and ``Plugin_Updater``
Both classes extend the abstract ``Updater`` class and are created by ``Boot::add()``.

| Method or property | Description |
| --- | --- |
| ``$folder`` | The folder of the theme or plugin within ``wp-content/themes`` or ``wp-content/plugins``. |
| ``$slug`` | The slug of the theme (its folder) or plugin (its main file name without ``.php``). Empty if the plugin could not be detected, in which case no hooks are added. |
| ``$type`` | Either ``theme`` or ``plugin``. |
| ``get_hosts()`` | Returns the hosts used for update checks and downloads: ``api.github.com``, ``github.com`` and ``codeload.github.com`` for GitHub, or the host of a custom source. |
| ``check_update( $transient )`` | Callback for the update transient filters, which adds the update to the transient if a newer version is available. |
| ``authorize_request( $args, $url )`` | Callback for the ``http_request_args`` filter, which adds the access token to requests for the configured GitHub or GitLab repository. |
| ``clear_transient()`` | Deletes the cached update check. |
| ``Plugin_Updater::plugin_info( $response, $action, $args )`` | Callback for the ``plugins_api`` filter, which provides the name, author, author url, homepage (the ``Plugin URI`` header) and description of the plugin for the "View details" screen. |

### Hooks
WP Updater does not add any filters or actions of its own. It hooks into the following WordPress hooks:

| Hook | Type | Used for |
| --- | --- | --- |
| ``http_request_args`` | filter | Enforcing SSL verification (priority 10, only added in the admin, during cron and during WP-CLI) and adding the access token (priority 15, only if a token is set). |
| ``upgrader_source_selection`` | filter | Renaming the downloaded package to the folder of the theme or plugin. Only added in the admin, during cron and during WP-CLI. |
| ``pre_set_site_transient_update_themes`` | filter | Checking for theme updates. |
| ``pre_set_site_transient_update_plugins`` | filter | Checking for plugin updates. |
| ``delete_site_transient_update_themes`` | action | Clearing the cached update check of themes. |
| ``delete_site_transient_update_plugins`` | action | Clearing the cached update check of plugins. |
| ``plugins_api`` | filter | Providing plugin information (priority 20). |
| ``admin_notices`` | action | Displaying configuration errors. |
