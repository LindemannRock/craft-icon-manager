# Changelog

## [5.18.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.18.0...v5.18.1) - 2026-12-29


### Fixed

* **cp:** display Norwegian Bokmål for Craft accounts ([269a80e](https://github.com/LindemannRock/craft-icon-manager/commit/269a80ef9a926b7b955df0e4fcd995c12cadc9ed))
* **cp:** preserve header action order on narrow screens ([a28e2e5](https://github.com/LindemannRock/craft-icon-manager/commit/a28e2e569879e4179dfae6a8cb183cfcb275e502))
* **deps:** require Base 5.44.0 and Logging Library 5.21.4 ([9319719](https://github.com/LindemannRock/craft-icon-manager/commit/931971942159e0c157299cb01667d4bd77b08b5c))
* **deps:** require Craft 5.12.7 ([7fd2940](https://github.com/LindemannRock/craft-icon-manager/commit/7fd2940640a5a75d2d4958222aa26e0f97508f81))

## [5.18.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.17.1...v5.18.0) - 2026-12-11


### Added

* **i18n:** add "Manage Settings" translation across multiple locales ([3131bff](https://github.com/LindemannRock/craft-icon-manager/commit/3131bff8d4c3c6e2bcb5b0acf16eb58ac7557774))
* **icon-sets:** add asset-folder sources and settings ([7a39546](https://github.com/LindemannRock/craft-icon-manager/commit/7a395460a83d0c4505381b70c8907c03baffb5be))
* **icon-sets:** remove optimization tools and add searchable previews ([4a77994](https://github.com/LindemannRock/craft-icon-manager/commit/4a77994c25241955699978191661a773afae1865))
* **migrations:** add schema 1.0.1 settings upgrade ([9a87d59](https://github.com/LindemannRock/craft-icon-manager/commit/9a87d590f8b346ad9d05cbb970cc67d5109120d1))


### Fixed

* **cache:** support disposable cache storage ([29e09cc](https://github.com/LindemannRock/craft-icon-manager/commit/29e09cc51a6ea9b523db1547c0244fe8110eca8b))
* **cli:** report failed SVGO files and return failure status ([74c761e](https://github.com/LindemannRock/craft-icon-manager/commit/74c761e403278b7fcd1b21b64cfa2fd382ac1ac9))
* **cp:** enforce bulk volume permissions and render labels as text ([f4ca39f](https://github.com/LindemannRock/craft-icon-manager/commit/f4ca39f8d05adab0d7a5bdb38dfde05d5558195a))
* **deps:** require Craft 5.12.6, Base 5.41.1 and Logging Library 5.21.2 ([30730cb](https://github.com/LindemannRock/craft-icon-manager/commit/30730cb4d110e69a46eb879010c9cd109d3896c8))
* **fields:** index search keywords for multi-icon field values ([1311580](https://github.com/LindemannRock/craft-icon-manager/commit/1311580441cd57da959b82716231217eb1186e33))
* **fields:** isolate custom labels for each icon selection ([a2baa5e](https://github.com/LindemannRock/craft-icon-manager/commit/a2baa5ef6976ff9081f85fcd8648333e2d1be35b))
* **fields:** support Craft Cloud asset delivery ([94a5bb2](https://github.com/LindemannRock/craft-icon-manager/commit/94a5bb2810c18dbdff876a1214cfdfe550c3eb3f))
* remove unused linkMode parameter from error summary ([486f3a3](https://github.com/LindemannRock/craft-icon-manager/commit/486f3a3ea3d1237a86ebf05952dccd71c3941d45))
* **settings:** escape cache and icon sets location messages ([7d0463c](https://github.com/LindemannRock/craft-icon-manager/commit/7d0463cbcfd2f748035e739a756b558f9ecd1c8a))
* **settings:** honor whole-map icon type overrides ([5401555](https://github.com/LindemannRock/craft-icon-manager/commit/54015553bd5555c2a08ff58c5ae6c93c2dbc8332))
* **settings:** remove unused translation category from error summary ([390afcf](https://github.com/LindemannRock/craft-icon-manager/commit/390afcf24293805c67cefe8d14f2bd1e74dcbd8c))

## [5.17.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.17.0...v5.17.1) - 2026-06-29


### Fixed

* correct status filter label for enabled and disabled states ([4323323](https://github.com/LindemannRock/craft-icon-manager/commit/43233235276d48de88582dc170c088c636a7d64b))
* handle unsupported font file formats in WebFont class ([249ff7b](https://github.com/LindemannRock/craft-icon-manager/commit/249ff7bb0376d9025c9a70c66290d5c1accb0d9c))

## [5.17.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.16.0...v5.17.0) - 2026-06-20


### Added

* **i18n:** correct translations for icon set deletion prompts across locales ([ebce3f5](https://github.com/LindemannRock/craft-icon-manager/commit/ebce3f5b3bd5a3b4d27a9e2a6d1b533a985911aa))

## [5.16.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.15.0...v5.16.0) - 2026-06-18


### Added

* add backups management for icon sets ([b540f48](https://github.com/LindemannRock/craft-icon-manager/commit/b540f48e30704f2a49290968fc250d29c11afcb2))
* add configurable optimization backup storage ([6aa1a21](https://github.com/LindemannRock/craft-icon-manager/commit/6aa1a21a91920d097b53b9461548734f7f34aa9e))


### Fixed

* **i18n:** correct translations across multiple locales ([1bc6fe5](https://github.com/LindemannRock/craft-icon-manager/commit/1bc6fe5faaca6837de04712bca3f721a9080375b))

## [5.15.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.14.0...v5.15.0) - 2026-06-07


### Added

* add act-static-analysis script for CI integration ([3181dbf](https://github.com/LindemannRock/craft-icon-manager/commit/3181dbf1b706c68adbaa0b11c7b5d4bf493381b2))
* add base plugin overrides for date/time formatting ([05bd6df](https://github.com/LindemannRock/craft-icon-manager/commit/05bd6df5107ddfd283a50a0fdffd7bf8a5c183aa))
* add delete action for icon sets in edit form ([f94cb97](https://github.com/LindemannRock/craft-icon-manager/commit/f94cb97f0e5d23c13387dc25473ea6470fc2ec53))
* add icon set ID and handle display in edit template ([5074a00](https://github.com/LindemannRock/craft-icon-manager/commit/5074a00557f09f863f45e7a8c0afa391cbec713a))
* add save and continue editing functionality to icon set form ([d967d92](https://github.com/LindemannRock/craft-icon-manager/commit/d967d92b6c6444e63bfa3219758bf6c4bb77c3ae))
* **cli:** add HelpController for cli command assistance ([fe6149f](https://github.com/LindemannRock/craft-icon-manager/commit/fe6149f1cbe59507bf350e5404e76c1300eda688))
* **controllers:** add filtering and sorting for icon sets in actionIndex ([7b5b571](https://github.com/LindemannRock/craft-icon-manager/commit/7b5b57113fbed3a843791270548011a07af0d074))
* **i18n:** add "save and continue editing" translation string ([b14ca7c](https://github.com/LindemannRock/craft-icon-manager/commit/b14ca7c18fa7b23ca5a2bb607da5eda0df2d82d3))
* **i18n:** add confirmation string for deleting icon sets ([9193d4b](https://github.com/LindemannRock/craft-icon-manager/commit/9193d4b06a1cc0f1c418fcab381d94a061b723fb))
* **i18n:** add Craft path alias usage instructions in translations ([b699529](https://github.com/LindemannRock/craft-icon-manager/commit/b6995294ec3668c41f74acbbf2f550c85849f437))
* **i18n:** add ID translation key in multiple languages ([fd1858f](https://github.com/LindemannRock/craft-icon-manager/commit/fd1858fcc93dd0cf696547ade21a0911ce3c16d9))
* **i18n:** add new translation keys for icon management ([df73c38](https://github.com/LindemannRock/craft-icon-manager/commit/df73c3842bd0f613780bb3798762e2de80dac2b0))
* **i18n:** add new translation strings for icon management ([c42f458](https://github.com/LindemannRock/craft-icon-manager/commit/c42f458aa885d544dc8a113c3cea4e49131367f6))
* **i18n:** add new validation messages and icon sets location ([f2e59ed](https://github.com/LindemannRock/craft-icon-manager/commit/f2e59edcd39b88b6716ed1d4d76516fb16efcd11))
* **i18n:** update icon manager translations for multiple languages ([5612e5b](https://github.com/LindemannRock/craft-icon-manager/commit/5612e5b973380910ab596b1a9cf8cf52e71e8044))
* **settings:** add base plugin overrides for time and date formats ([52ea805](https://github.com/LindemannRock/craft-icon-manager/commit/52ea805b69f282f03b7f495cacf8eb5389367fe1))
* **settings:** add icon sets and optimization backup location info ([82074ad](https://github.com/LindemannRock/craft-icon-manager/commit/82074ad8c6700ae54bca525b4302edda8c318cd4))
* **settings:** add optimization options for icon processing ([9d11275](https://github.com/LindemannRock/craft-icon-manager/commit/9d11275234d6c3a5697775d9ec605e977562b147))
* **settings:** add resolved icon sets and optimization backup paths ([0469ebc](https://github.com/LindemannRock/craft-icon-manager/commit/0469ebc8d0dc1b67c02fe886ed2564453850aabd))
* **settings:** add storage path validation for icon sets ([31a33fa](https://github.com/LindemannRock/craft-icon-manager/commit/31a33fac418496fae18fd8a569e4374915745b43))
* **settings:** handle empty multi-state select values in settings ([8e8c228](https://github.com/LindemannRock/craft-icon-manager/commit/8e8c228bd79d195ea5b573d2d31fa5c4df914a30))
* **settings:** integrate additional settings traits for enhanced configuration ([9aed549](https://github.com/LindemannRock/craft-icon-manager/commit/9aed5497a7f4ad3870b5f85eff65311d5496f4bc))
* **settings:** replace text fields with partials for plugin name and log level ([ba44ab4](https://github.com/LindemannRock/craft-icon-manager/commit/ba44ab43614447d8a5cc441c8a71da953aee7205))


### Fixed

* add containment guard for icon set folder path resolution ([221bb35](https://github.com/LindemannRock/craft-icon-manager/commit/221bb35d8679ffb2bea76737a4fef8b104ef6f7c))
* **controllers:** add containment guard for icon set folder paths ([14c823b](https://github.com/LindemannRock/craft-icon-manager/commit/14c823bec7b83c0e2eba53ea1688419bf67cfff5))
* **controllers:** remove unique handle generation for icon sets ([b8a5bdc](https://github.com/LindemannRock/craft-icon-manager/commit/b8a5bdcec7338a89daf132023e883f4a7eac638c))
* **controllers:** resolve path handling for icon set folder restoration ([d276a12](https://github.com/LindemannRock/craft-icon-manager/commit/d276a1262799fc0b1f8fcbb9459c7cacec4c534e))
* correct error handling display in icon set edit template ([1cc38e1](https://github.com/LindemannRock/craft-icon-manager/commit/1cc38e1e2a8a29f51fc51a50e7868ed566d1b6fe))
* correct status display for icon sets in edit template ([21299cf](https://github.com/LindemannRock/craft-icon-manager/commit/21299cfaf53fdd57467ffd3b762f34ed42a6cc21))
* ensure unique handle for new icon sets during save ([9e0a90c](https://github.com/LindemannRock/craft-icon-manager/commit/9e0a90cdc5bbb532f33c9a58107d206a53127628))
* **i18n:** correct handle uniqueness messages in translations ([ef2cb8c](https://github.com/LindemannRock/craft-icon-manager/commit/ef2cb8c3d6687c42ed83c44d5ca5f49778dfd542))
* **i18n:** correct permission error messages in controllers ([efc8b56](https://github.com/LindemannRock/craft-icon-manager/commit/efc8b5618536a8da221bc4960e2a03b20a1ed8e3))
* **i18n:** correct Portuguese translations for logs and backups ([b21dbc7](https://github.com/LindemannRock/craft-icon-manager/commit/b21dbc765403cc0f021e5a47c5176c3f3d847820))
* **i18n:** correct pronouns in Norwegian and Swedish translation strings ([a613ed3](https://github.com/LindemannRock/craft-icon-manager/commit/a613ed3d6216e98885b29ce74336ffd030cfb141))
* **i18n:** correct punctuation in icon set deletion message ([e1c7229](https://github.com/LindemannRock/craft-icon-manager/commit/e1c72293bbb32e1519414ff3b8d9396c3d6223fd))
* **i18n:** correct punctuation in Japanese translation strings ([7e7bf75](https://github.com/LindemannRock/craft-icon-manager/commit/7e7bf756fcd37b0f1f66fa4cd2fd5c5be05b9e1b))
* **i18n:** correct Spanish translation for cache performance description ([5756306](https://github.com/LindemannRock/craft-icon-manager/commit/57563065d580c565464fb6a47f29fb8db95a9e9f))
* **i18n:** correct translation keys for button and date labels ([9586bba](https://github.com/LindemannRock/craft-icon-manager/commit/9586bbacf436326f3b22e2f7207ce151172f4562))
* **i18n:** remove 'Live' translation string ([566b3cc](https://github.com/LindemannRock/craft-icon-manager/commit/566b3ccf37595e0b45fc1bb6870f67ee72c9421b))
* **icon-set-backup:** correct date formatting for backup timestamps ([5378918](https://github.com/LindemannRock/craft-icon-manager/commit/5378918c415787428638c3ba68d2136a3ef64594))
* **icon-sets:** correct date formatting for backup timestamps and update labels ([ed190d4](https://github.com/LindemannRock/craft-icon-manager/commit/ed190d4c6b97f323ffa5bbaf3737b8361d069319))
* **icon-sets:** correct date formatting for created and updated fields ([6fce62c](https://github.com/LindemannRock/craft-icon-manager/commit/6fce62c356d48c0ed481a1b45220e31020c33cd4))
* **icon:** resolve path handling for icon set file retrieval ([8501f32](https://github.com/LindemannRock/craft-icon-manager/commit/8501f326fd38bfefd0d5c09fc5aa724d1ec59e70))
* redirect to icon sets list after saving icon set ([936b079](https://github.com/LindemannRock/craft-icon-manager/commit/936b0791fa2dbf5c95515f1291a57155531aa3b6))
* redirect to posted URL after saving icon set ([f1c5ca3](https://github.com/LindemannRock/craft-icon-manager/commit/f1c5ca38021697ae455f77ba6942df2c78e58f8d))
* resolve icon set folder path handling in SvgOptimizerService ([cf8b918](https://github.com/LindemannRock/craft-icon-manager/commit/cf8b9187df5fa57abbe8c0e67fa2c5f60e39393a))
* **settings:** clarify icon sets path instructions and add usage tip ([33443fb](https://github.com/LindemannRock/craft-icon-manager/commit/33443fb8062c82f661ae085bd03619bd52cd6cec))
* **settings:** correct error message for saving settings ([6ebb24d](https://github.com/LindemannRock/craft-icon-manager/commit/6ebb24dfb3bb9f759e05eddf35c41c1d502c9c5c))
* **settings:** update icon sets path instructions for clarity ([efdc574](https://github.com/LindemannRock/craft-icon-manager/commit/efdc57401c02566584cfc91f7bf5837f97920208))
* **svg:** add containment guard for sprite file path resolution ([edd8d1e](https://github.com/LindemannRock/craft-icon-manager/commit/edd8d1e8370311ad5f85fe838cc0e2262070b95d))
* **webfont:** add containment guard for font file path resolution ([bdfd29d](https://github.com/LindemannRock/craft-icon-manager/commit/bdfd29da5631198ee69dde3b6cc8244ccf9a7ed2))

## [5.14.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.13.0...v5.14.0) - 2026-05-21


### Added

* add attribute labels for Icon, IconSet, and Settings models ([1c948ad](https://github.com/LindemannRock/craft-icon-manager/commit/1c948add7c2b0d7061110838653fdb6eb9334653))
* add new properties to SettingsRecord for enhanced configuration ([0f41315](https://github.com/LindemannRock/craft-icon-manager/commit/0f41315c27a591cfcc620cfb2d1e1975e7a6c954))
* add pre-commit hook for ECS and PHPStan checks ([12f4351](https://github.com/LindemannRock/craft-icon-manager/commit/12f43514d65f7865fa757c0b626b452ea8f28e28))
* **guards:** implement path traversal guards for icon set operations ([38d1683](https://github.com/LindemannRock/craft-icon-manager/commit/38d1683a6e625bceb25e7bdba76741ea01408346))
* **i18n:** Add 12-language translation support across EN, DE, FR, NL, ES, AR, IT, PT, JA, SV, DA, NO ([5deba6e](https://github.com/LindemannRock/craft-icon-manager/commit/5deba6e630a78fcdb787ed0573ab998ac8e5fd3e))
* **i18n:** add translation issue template for reporting language problems ([c16bc3b](https://github.com/LindemannRock/craft-icon-manager/commit/c16bc3b5fd93cd504b432f47b02b7e2c8b2b2bc3))
* **icon:** enhance SVG sanitization and improve font serving security ([bfa3ade](https://github.com/LindemannRock/craft-icon-manager/commit/bfa3adefdf821b680b32e987e1b45912b047e4e5))
* promote sanitizeSvg method to public static for reuse ([0a38c65](https://github.com/LindemannRock/craft-icon-manager/commit/0a38c65fe4557b3634dea9e6d1f2673992c8fc41))
* **tests:** add integration tests for IconsService and SvgSprite functionality ([f9f8486](https://github.com/LindemannRock/craft-icon-manager/commit/f9f84863b04ce96e58ab8de0fba1d66bbc8bf213))
* **variable:** add tests for sprite injection and sanitization ([779f941](https://github.com/LindemannRock/craft-icon-manager/commit/779f941ded57a4e8086b40ca6098b9663cb8b659))


### Fixed

* add containment guard and sanitize sprite content in renderIcon method ([f869ca1](https://github.com/LindemannRock/craft-icon-manager/commit/f869ca15739157bad4ee9bee83c86567f9c824d0))
* **cache:** switch Redis cache deletion to use PluginHelper ([5e9529c](https://github.com/LindemannRock/craft-icon-manager/commit/5e9529c23b1b08273426df0179c6b07d43732a7e))
* correct label casing for plugin name and icon sets path ([00c0a85](https://github.com/LindemannRock/craft-icon-manager/commit/00c0a8524508c31f3ce364c550686789264b63b0))
* enhance sprite content sanitization and containment guard ([2a1be01](https://github.com/LindemannRock/craft-icon-manager/commit/2a1be01a7a819843619b8fce1e5a5c62b095d5e0))
* **fields:** correct console guard short-circuit order ([de1ec84](https://github.com/LindemannRock/craft-icon-manager/commit/de1ec84c419579f6e1258f960cb73297b0e7f0c1))
* **i18n:** correct label casing for plugin name and icon sets path in multiple languages ([af966c2](https://github.com/LindemannRock/craft-icon-manager/commit/af966c21243a7d053b1e3fe5aae7a14d5a50b02b))
* **i18n:** correct translation category for icon names ([0af3d6c](https://github.com/LindemannRock/craft-icon-manager/commit/0af3d6cbc69874331539dc3f080ed16729308c6e))
* **icon:** enhance SVG sanitization to prevent XSS vulnerabilities ([e75a51a](https://github.com/LindemannRock/craft-icon-manager/commit/e75a51ad135f68fdd547f4ed6143e1c541e906c7))
* **iconSets:** update icon set folder path and placeholder text ([da2fa13](https://github.com/LindemannRock/craft-icon-manager/commit/da2fa13ffbfe11f3bd70a23d9c04d51b3aadad55))
* **icons:** switch cache invalidation to use PluginHelper for Redis ([7173c8a](https://github.com/LindemannRock/craft-icon-manager/commit/7173c8a7ede03fc5e9cae6268250437b811d97fd))
* **plugin:** switch cache deletion to use PluginHelper for Redis ([b59a94c](https://github.com/LindemannRock/craft-icon-manager/commit/b59a94c2474a32a850f147e8ddfb1ec478d42c7b))
* restrict unserialize to Icon model for cache loading ([9dfeac4](https://github.com/LindemannRock/craft-icon-manager/commit/9dfeac47fc9a68b95d59d07afee173a0f2ba6566))
* **serve-sprite:** add containment guard to prevent arbitrary file access ([a1eed0c](https://github.com/LindemannRock/craft-icon-manager/commit/a1eed0cdd398a59fd8a024991d0d1425e758e82e))
* switch cache serialization from serialize to JSON encoding ([3e4d9ea](https://github.com/LindemannRock/craft-icon-manager/commit/3e4d9ea498f1946304ecb68718d6213ad67ba258))
* switch cache serialization from unserialize to JSON encoding ([41fe3c4](https://github.com/LindemannRock/craft-icon-manager/commit/41fe3c433662dbf2e537838be75feb16b65f0ae5))
* update card includes to remove unnecessary path segments ([a146068](https://github.com/LindemannRock/craft-icon-manager/commit/a14606861836f93a949d7da60840fc5766aff822))
* update copyright year to 2025-2026 in multiple files ([2fd06bf](https://github.com/LindemannRock/craft-icon-manager/commit/2fd06bf02438099f71688800ffa4dabff2182b50))
* update copyright year to 2025-2026 in OptimizeController ([9163475](https://github.com/LindemannRock/craft-icon-manager/commit/91634751bd142c58836cdd5a0ace0236af451291))

## [5.13.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.12.1...v5.13.0) - 2026-05-06


### Features

* add issue templates for bug reports, feature requests, and questions ([84fbf98](https://github.com/LindemannRock/craft-icon-manager/commit/84fbf983d55764d155b1234d33eeb46e14ba6e6d))


### Bug Fixes

* apply config overrides through shared settings helper ([95b6129](https://github.com/LindemannRock/craft-icon-manager/commit/95b61290c4e06d6c9fbd0bdbdd8e73a99faa88d4))
* clarify plugin name description in Settings model ([b84d3ba](https://github.com/LindemannRock/craft-icon-manager/commit/b84d3bac80d369fff9452ba650698c1103dc8374))
* drop PAT requirement for release-please — use built-in GITHUB_TOKEN ([6fcee64](https://github.com/LindemannRock/craft-icon-manager/commit/6fcee64818b3afe97898dec0ba5a4b5d2979fb97))
* **translations:** clarify plugin name description in settings ([bf48d37](https://github.com/LindemannRock/craft-icon-manager/commit/bf48d378dca5e729ee542e6cf15370d39be05116))
* update copyright year in English translation strings ([861b1ba](https://github.com/LindemannRock/craft-icon-manager/commit/861b1ba3d9f386fc3c653961c259e9f9f13c3acd))

## [5.12.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.12.0...v5.12.1) - 2026-04-05


### Bug Fixes

* read-only settings page accessibility flag ([1b3726f](https://github.com/LindemannRock/craft-icon-manager/commit/1b3726fd730b93d527519da9f62400d725c2511c))
* translate installation experience strings to Craft CMS ([b70eb10](https://github.com/LindemannRock/craft-icon-manager/commit/b70eb10fed76940dc3ef835c810805808fb5c183))

## [5.12.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.11.2...v5.12.0) - 2026-03-17


### Features

* **installExperience:** add installation experience configuration ([1413712](https://github.com/LindemannRock/craft-icon-manager/commit/14137120148a88aeca14f6fff156f886351be21e))
* **svg-optimization:** add new settings for SVG optimization controls ([d10231e](https://github.com/LindemannRock/craft-icon-manager/commit/d10231e9b2120bf1a33457c8e794513cdb2c1867))
* **svg-optimization:** upgrade to php-svg-optimizer v8 with new rules ([6ca94f1](https://github.com/LindemannRock/craft-icon-manager/commit/6ca94f1eacb3692f13a3c30f874de10aa7d1356c))


### Bug Fixes

* **settings:** remove redundant submit button from settings forms ([8747610](https://github.com/LindemannRock/craft-icon-manager/commit/8747610c50dd6dd05eaa9eca9fad5823393ad137))


### Miscellaneous Chores

* **git:** update .gitignore and .gitattributes for asset management ([26b10f0](https://github.com/LindemannRock/craft-icon-manager/commit/26b10f0c80a65108dea7f66936d67548479960ea))
* **templates:** remove unused info-box and plugin-credit components ([cc4953f](https://github.com/LindemannRock/craft-icon-manager/commit/cc4953f5ddc5411bc3db5bfd0447e2676fecec80))

## [5.11.2](https://github.com/LindemannRock/craft-icon-manager/compare/v5.11.1...v5.11.2) - 2026-03-04


### Bug Fixes

* **settings:** improve validation and error handling for settings ([93e1f4a](https://github.com/LindemannRock/craft-icon-manager/commit/93e1f4a9a1b9a87ee8bded0b796dd9714f34f6bf))


### Miscellaneous Chores

* **.gitignore:** remove development files and update internal directory ([4df5ec2](https://github.com/LindemannRock/craft-icon-manager/commit/4df5ec29880d8a55cf3c239fce1f40992b8056b7))

## [5.11.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.11.0...v5.11.1) - 2026-02-23


### Bug Fixes

* **IconSetsController, SettingsController, index.twig:** update permissions for icon sets management ([481d567](https://github.com/LindemannRock/craft-icon-manager/commit/481d5670365ec48212277ee2fb5f59cdc974aa40))
* **IconSetsController:** use App::env for environment variables ([33c9d12](https://github.com/LindemannRock/craft-icon-manager/commit/33c9d123cead1ccd788316a1108a51a5a026871d))
* **SettingsController:** validate and sanitize settings section parameter ([fa4e7ee](https://github.com/LindemannRock/craft-icon-manager/commit/fa4e7ee36230216cd10baf10f2ac7c7ccdfea4d5))


### Miscellaneous Chores

* add .gitattributes with export-ignore for Packagist distribution ([65f5e79](https://github.com/LindemannRock/craft-icon-manager/commit/65f5e79fb579366f2edf3091edeebb50b30b2887))
* switch to Craft License for commercial release ([d268974](https://github.com/LindemannRock/craft-icon-manager/commit/d268974fe0ac6fd6f74183009671e860d3d30efc))

## [5.11.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.10.2...v5.11.0) - 2026-02-07


### Features

* **gql:** add IconType and IconTypeGenerator for GraphQL integration ([0b24a27](https://github.com/LindemannRock/craft-icon-manager/commit/0b24a27f83d6849a67947fc2f17bc01dbfbc83c5))

## [5.10.2](https://github.com/LindemannRock/craft-icon-manager/compare/v5.10.1...v5.10.2) - 2026-02-05


### Bug Fixes

* **iconManager:** update [@since](https://github.com/since) version in getCpSections method ([6193d8f](https://github.com/LindemannRock/craft-icon-manager/commit/6193d8fde2eb2e2de2b05201b86423489488f88d))

## [5.10.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.10.0...v5.10.1) - 2026-01-21


### Bug Fixes

* correct header title in general settings template ([9c074c7](https://github.com/LindemannRock/craft-icon-manager/commit/9c074c7996738d1517a7cf29b125fdc23a1e2631))

## [5.10.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.9.4...v5.10.0) - 2026-01-16


### Features

* enhance icon set details with status and actions ([bc335f4](https://github.com/LindemannRock/craft-icon-manager/commit/bc335f48fab6ee4f5e35e2dc09cdd253a819eff1))


### Bug Fixes

* reorganize and standardize analytics templates ([d6b27a6](https://github.com/LindemannRock/craft-icon-manager/commit/d6b27a6a8538d978634bd1e2ce8f563c15d43df3))
* update cache location message to use iconHelper.cacheBasePath ([4319373](https://github.com/LindemannRock/craft-icon-manager/commit/4319373342d2b0c9137513ca974fdb1562bdf36b))
* update hardcoded cache paths with PluginHelper for consistency ([4b313cc](https://github.com/LindemannRock/craft-icon-manager/commit/4b313ccb04e8bafc80aa7d1a6ea9e449bd7262ad))
* update PluginHelper bootstrap to include download permissions for logging ([69c1060](https://github.com/LindemannRock/craft-icon-manager/commit/69c106070f55056393d324d82e5f5bc6ce354786))

## [5.9.4](https://github.com/LindemannRock/craft-icon-manager/compare/v5.9.3...v5.9.4) - 2026-01-11


### Bug Fixes

* set pluginName in iconmanager_settings to not null with default value 'Icon Manager' ([f5e4641](https://github.com/LindemannRock/craft-icon-manager/commit/f5e46418295ae7f8b5ee3710bce1ba9f1acf5085))

## [5.9.3](https://github.com/LindemannRock/craft-icon-manager/compare/v5.9.2...v5.9.3) - 2026-01-11


### Bug Fixes

* set default pluginName in iconmanager_settings to 'Icon Manager' ([75d4744](https://github.com/LindemannRock/craft-icon-manager/commit/75d4744db6c94613cd9c142733bd85ab819240ef))

## [5.9.2](https://github.com/LindemannRock/craft-icon-manager/compare/v5.9.1...v5.9.2) - 2026-01-11


### Bug Fixes

* update pluginName type and improve displayName method in ClearIconCache utility ([944b9ea](https://github.com/LindemannRock/craft-icon-manager/commit/944b9eac135f1ce19b005c0026128b34295d26fd))

## [5.9.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.9.0...v5.9.1) - 2026-01-11


### Bug Fixes

* simplify displayName method in ClearIconCache utility ([13303e5](https://github.com/LindemannRock/craft-icon-manager/commit/13303e5972da19cdcf3c8735aef90ddf96609d80))

## [5.9.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.8.0...v5.9.0) - 2026-01-08


### Features

* **icon-manager:** Add granular user permissions system ([51d80e8](https://github.com/LindemannRock/craft-icon-manager/commit/51d80e8af9405bd2de18868127e58f6d8817a675))
* streamline user permissions checks for icon sets access ([3340342](https://github.com/LindemannRock/craft-icon-manager/commit/33403424462424aa1ac4697e57d2e5f3db52b940))
* update user permissions labels to include dynamic names ([a67d874](https://github.com/LindemannRock/craft-icon-manager/commit/a67d87486bb3eddd54255e12f83672f764c0d7be))


### Bug Fixes

* refactor quick actions visibility logic in index.twig ([0ded170](https://github.com/LindemannRock/craft-icon-manager/commit/0ded170412ebe7009c8f2f3faf8585008707e787))
* update success message for settings save action ([76843a0](https://github.com/LindemannRock/craft-icon-manager/commit/76843a03d9f28c5f9d0f5cd76889ffb4ae3c3b7f))

## [5.8.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.7.1...v5.8.0) - 2026-01-06


### Features

* migrate to shared base plugin ([5ac5983](https://github.com/LindemannRock/craft-icon-manager/commit/5ac5983f2572aeb7c706966ea54692a2009c7309))

## [5.7.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.7.0...v5.7.1) - 2026-01-04


### Bug Fixes

* add missing PHP SVG Optimizer settings to installation migration ([356a658](https://github.com/LindemannRock/craft-icon-manager/commit/356a658c6b984e303c40d9ed4b1113f5415f2aff))

## [5.7.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.6.0...v5.7.0) - 2025-12-19


### Features

* add color coding for icon types in the icon sets index ([033dca0](https://github.com/LindemannRock/craft-icon-manager/commit/033dca051494d1adc51b7df9b81f965704e9354f))
* enhance cache duration settings with human-readable format and validation ([e17addb](https://github.com/LindemannRock/craft-icon-manager/commit/e17addb25f59381af265a021983fdb6dbef726ad))


### Bug Fixes

* improve display name handling by trimming whitespace in cache options ([dcba4b8](https://github.com/LindemannRock/craft-icon-manager/commit/dcba4b8dee069cdb3ffd0a58d6b6913b7b30b00e))

## [5.6.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.5.0...v5.6.0) - 2025-12-16


### Features

* add cache storage method configuration for icon management ([ad66105](https://github.com/LindemannRock/craft-icon-manager/commit/ad66105582290f5ef3f1d505899c6ee98d0b69e6))
* add cache storage method configuration to icon settings ([9aa99af](https://github.com/LindemannRock/craft-icon-manager/commit/9aa99af66cef9625850c500e1fa0e57f6309021b))
* implement Redis cache support for icon management and enhance cache clearing functionality ([6f89d1d](https://github.com/LindemannRock/craft-icon-manager/commit/6f89d1d4d52932b0b557063833373f7e468485d7))
* update caching configuration to support file and Redis storage methods ([6433373](https://github.com/LindemannRock/craft-icon-manager/commit/64333736d7291ee3d848cb53696f08ca45767a2d))


### Bug Fixes

* refine cache status display for Redis storage method ([bd5d1c9](https://github.com/LindemannRock/craft-icon-manager/commit/bd5d1c9e55f717f606c8132dae904b57075a2ed8))

## [5.5.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.4.0...v5.5.0) - 2025-12-04


### Features

* add [@since](https://github.com/since) annotations to various classes and files for version tracking ([70c6db6](https://github.com/LindemannRock/craft-icon-manager/commit/70c6db6c9a40d5b35c6169713234d0e9e564fc7f))
* add Info Box component template ([f30b6d8](https://github.com/LindemannRock/craft-icon-manager/commit/f30b6d8ce6ed4e5cd84eb2e45193109dc03a7b4e))
* Add PHPStan and EasyCodingStandard support ([39626d0](https://github.com/LindemannRock/craft-icon-manager/commit/39626d0c975eedb2e5586b0cc07c0ca32611cf0e))
* Refactor and enhance various components for improved functionality and clarity ([1da2e6b](https://github.com/LindemannRock/craft-icon-manager/commit/1da2e6b85b25a154d76f7f30b11d7c3e568d4248))
* update titles in settings templates for clarity ([c049862](https://github.com/LindemannRock/craft-icon-manager/commit/c049862990e4c78c435c0a545c8e013a88f1e666))

## [5.4.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.3.0...v5.4.0) - 2025-11-15


### Features

* add MIT License file ([7cb19b7](https://github.com/LindemannRock/craft-icon-manager/commit/7cb19b7f8c1111005b78800349c2c557edf062ae))

## [5.3.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.2.0...v5.3.0) - 2025-11-14


### Features

* add Twig extension for plugin name helpers and enhance display name methods ([f248e4d](https://github.com/LindemannRock/craft-icon-manager/commit/f248e4d8ec6a1181ec475ea070d3c9ae25f3b0b2))
* enhance SVG backup and optimization features with includeSubfolders option ([3a2607f](https://github.com/LindemannRock/craft-icon-manager/commit/3a2607f213a82cbf1bbc32d052c8aa3d1c2ea186))
* improve SVG optimization feedback and cleanup backup handling ([e79e7d8](https://github.com/LindemannRock/craft-icon-manager/commit/e79e7d83e77da1c61b7c0bef4939675680874c53))
* **svg-optimizer:** add user-controlled optimization rules and reorganize settings UI ([7c1179a](https://github.com/LindemannRock/craft-icon-manager/commit/7c1179a8545349ee9297e2acd26b67f2b1c6e7d8))
* update overview heading to include dynamic plugin name ([94e668e](https://github.com/LindemannRock/craft-icon-manager/commit/94e668edc293979175a5b3963bd944ff1573f8bf))


### Bug Fixes

* update php-svg-optimizer version to ^7.3 for compatibility ([65c107c](https://github.com/LindemannRock/craft-icon-manager/commit/65c107c59b26b9db324b22e40ec25949d8cddfaf))

## [5.2.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.1.2...v5.2.0) - 2025-11-06


### Features

* enhance settings handling and add hidden input for section in templates ([26e3f1e](https://github.com/LindemannRock/craft-icon-manager/commit/26e3f1ea5d2c5fd6cae1d0f2a577c2ff0e518cc8))
* implement unique handle generation and validation for icon sets ([16169dc](https://github.com/LindemannRock/craft-icon-manager/commit/16169dc9bbebe95363670726a1679bc04a5e97c2))


### Bug Fixes

* add custom setter for enabledIconTypes to normalize boolean values ([5d29ac1](https://github.com/LindemannRock/craft-icon-manager/commit/5d29ac19fd7dbc3dba03b8f2a6a7c69b8beb0bc4))
* update logging documentation and configuration examples for improved clarity and best practices ([f0f5c96](https://github.com/LindemannRock/craft-icon-manager/commit/f0f5c96e92e75071fee8abed886813f07a288c41))

## [5.1.2](https://github.com/LindemannRock/craft-icon-manager/compare/v5.1.1...v5.1.2) - 2025-10-26


### Bug Fixes

* improve config attribute override detection in Settings model ([0c6d665](https://github.com/LindemannRock/craft-icon-manager/commit/0c6d665cea2190b13aadb36d2176f4ee8d108c9e))

## [5.1.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.1.0...v5.1.1) - 2025-10-26


### Bug Fixes

* reorganize configuration settings and update log level instructions ([2eae2e1](https://github.com/LindemannRock/craft-icon-manager/commit/2eae2e13c408f66591e232d6650c09981abcc564))

## [5.1.0](https://github.com/LindemannRock/craft-icon-manager/compare/v5.0.2...v5.1.0) - 2025-10-26


### Features

* integrate logging functionality across IconManager and related components ([fe8f8ec](https://github.com/LindemannRock/craft-icon-manager/commit/fe8f8ecd6f9867fe88c8c80397d8f579fcdc3b66))


### Bug Fixes

* settings management for Icon Manager plugin ([842681a](https://github.com/LindemannRock/craft-icon-manager/commit/842681a6bb4c5ee570b8f4de0d3bf025b27c2384))

## [5.0.2](https://github.com/LindemannRock/craft-icon-manager/compare/v5.0.1...v5.0.2) - 2025-10-22


### Bug Fixes

* update icon sets retrieval to filter by enabled types from settings ([8a5136d](https://github.com/LindemannRock/craft-icon-manager/commit/8a5136d4a60f310120e1cce8c4aecfeb7574ca66))
* update icon sets table layout and enhance bulk actions functionality ([e8e454c](https://github.com/LindemannRock/craft-icon-manager/commit/e8e454cff96e60ed70284f3b8af9a80feccba700))
* update logging configuration to use error level by default and set items per page ([ab77756](https://github.com/LindemannRock/craft-icon-manager/commit/ab7775645a4fc5613a9b15443951c79a74da60fc))

## [5.0.1](https://github.com/LindemannRock/craft-icon-manager/compare/v5.0.0...v5.0.1) - 2025-10-20


### Miscellaneous Chores

* update logging library dependency to version 5.0 and enhance README with additional badges ([9ca3cc1](https://github.com/LindemannRock/craft-icon-manager/commit/9ca3cc1b4ec7c4892b3376f83d3f1e18a9462d7e))

## [5.0.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.19.0...v5.0.0) - 2025-10-20


### Miscellaneous Chores

* bump version scheme to match Craft 5 ([fcf3353](https://github.com/LindemannRock/craft-icon-manager/commit/fcf3353578e9a48b2aaa8e9a7a671befaffa952d))

## [1.19.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.18.3...v1.19.0) - 2025-10-19


### Features

* add modern index layout with filtering, search, sorting, pagination and bulk actions to icon sets ([ba54863](https://github.com/LindemannRock/craft-icon-manager/commit/ba5486374d3611374092dc71db1dfc1b116bc997))


### Bug Fixes

* remove unnecessary whitespace in icon set edit template ([f0b9e9d](https://github.com/LindemannRock/craft-icon-manager/commit/f0b9e9d2c5aeee222b0011117d44f31c8176b004))
* set selected subnav item for icon sets edit template ([3fe45e1](https://github.com/LindemannRock/craft-icon-manager/commit/3fe45e12e851a52755a27391f552aa0884634e1b))

## [1.18.3](https://github.com/LindemannRock/craft-icon-manager/compare/v1.18.2...v1.18.3) - 2025-10-17


### Bug Fixes

* use settings for plugin name in logging configuration ([1c80df9](https://github.com/LindemannRock/craft-icon-manager/commit/1c80df924b679fc3d2425e4fefd6cab08a542a99))

## [1.18.2](https://github.com/LindemannRock/craft-icon-manager/compare/v1.18.1...v1.18.2) - 2025-10-16


### Bug Fixes

* update installation instructions for Composer and DDEV ([aea61a1](https://github.com/LindemannRock/craft-icon-manager/commit/aea61a1afaad99ea8883a0e2154053cbdce3c9a9))

## [1.18.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.18.0...v1.18.1) - 2025-10-16


### Bug Fixes

* remove logging-library repository configuration from composer.json ([21673b9](https://github.com/LindemannRock/craft-icon-manager/commit/21673b98d39b976093996106fa595bf4f2713287))

## [1.18.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.17.2...v1.18.0) - 2025-10-16


### Features

* Update logging configuration and add detailed logging documentation ([a9a55dc](https://github.com/LindemannRock/craft-icon-manager/commit/a9a55dc68645d37c8d55783564af9b6a775dafef))

## [1.17.2](https://github.com/LindemannRock/craft-icon-manager/compare/v1.17.1...v1.17.2) - 2025-10-16


### Bug Fixes

* Update display name retrieval for Icon Manager field ([f02b431](https://github.com/LindemannRock/craft-icon-manager/commit/f02b4310a360268444a12e58b1d4a90ea7dd592e))

## [1.17.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.17.0...v1.17.1) - 2025-10-15


### Bug Fixes

* Improve error logging for database settings loading and validation ([dbbe29c](https://github.com/LindemannRock/craft-icon-manager/commit/dbbe29cfc6cb04b57ceb35fa66f21945eb54ae63))

## [1.17.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.16.0...v1.17.0) - 2025-10-11


### Features

* Implement dynamic multi-language metadata support ([35c7637](https://github.com/LindemannRock/craft-icon-manager/commit/35c76379ed27a752ff59c932ffd4d3df66e5b573))


### Bug Fixes

* Implement proper multi-site support for custom labels and metadata ([a9a4d25](https://github.com/LindemannRock/craft-icon-manager/commit/a9a4d25f471bd052fe83f509ee27cd5a49714dcb))

## [1.16.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.15.0...v1.16.0) - 2025-10-11


### Features

* Enhance documentation with detailed configuration and usage examples ([b203fe7](https://github.com/LindemannRock/craft-icon-manager/commit/b203fe7e61c650804672beb5b2abd51f6949ace0))

## [1.15.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.14.1...v1.15.0) - 2025-10-11


### Features

* Add granular scan control settings for SVG optimization ([26bbea2](https://github.com/LindemannRock/craft-icon-manager/commit/26bbea2c5945cb81345d94013281ea3c37414a03))

## [1.14.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.14.0...v1.14.1) - 2025-10-11


### Bug Fixes

* Add plugin credit to preview and optimization tabs ([b7463ae](https://github.com/LindemannRock/craft-icon-manager/commit/b7463aea0111d13a69326cf2c002d6303054ad20))

## [1.14.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.13.2...v1.14.0) - 2025-10-10


### Features

* Add icon preview tab and improve SVG optimization ([b3a0d84](https://github.com/LindemannRock/craft-icon-manager/commit/b3a0d84520871479f72db50c9dc96a3c4fe205e3))

## [1.13.2](https://github.com/LindemannRock/craft-icon-manager/compare/v1.13.1...v1.13.2) - 2025-10-10


### Bug Fixes

* Preserve legal/license comments in SVG optimization ([c44c198](https://github.com/LindemannRock/craft-icon-manager/commit/c44c1981b0983b392e27818bef7e191672774d16))

## [1.13.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.13.0...v1.13.1) - 2025-10-10


### Bug Fixes

* Improve optimization page layout and formatting ([432ccbe](https://github.com/LindemannRock/craft-icon-manager/commit/432ccbe7ac501f6e9340ea0c2157cd90abcfde86))

## [1.13.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.12.0...v1.13.0) - 2025-10-10


### Features

* Enhance issue display logic and improve UI for optimization tab ([20af172](https://github.com/LindemannRock/craft-icon-manager/commit/20af172060247f062b9c4fedd0d977821a17df9f))

## [1.12.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.11.0...v1.12.0) - 2025-10-10


### Features

* Add global SVG optimization settings with UI controls ([114f784](https://github.com/LindemannRock/craft-icon-manager/commit/114f784755de22b92852b2d1320ea62fd785aa22))

## [1.11.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.10.1...v1.11.0) - 2025-10-10


### Features

* **logging:** Add structured context support to static icon set classes ([08da80d](https://github.com/LindemannRock/craft-icon-manager/commit/08da80d3d20be64b506eb6131f3e9fb3acac6e99))
* **logging:** Add structured logging to MaterialIcons and FontAwesome handlers ([6c0a974](https://github.com/LindemannRock/craft-icon-manager/commit/6c0a9745e1549e4b0bb9f33e459d4d5ac6c6cff7))


### Bug Fixes

* Initialize logging handle in IconsService ([2806b38](https://github.com/LindemannRock/craft-icon-manager/commit/2806b38e3e4a10f2da42b2800b829bea6ded4541))

## [1.10.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.10.0...v1.10.1) - 2025-10-09


### Bug Fixes

* logging to use LoggingLibrary trait consistently ([55b73af](https://github.com/LindemannRock/craft-icon-manager/commit/55b73af79fc44b79f986f0b35963077caffd1a28))

## [1.10.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.9.0...v1.10.0) - 2025-10-09


### Features

* add viewLogs and editSettings permissions to Icon Manager ([a300cc9](https://github.com/LindemannRock/craft-icon-manager/commit/a300cc94f85c9aaa9ed2c9ab281ddec1fdc11a6d))
* add WebFont support with proper font loading and icon type filtering ([ec1f9f2](https://github.com/LindemannRock/craft-icon-manager/commit/ec1f9f2a0b0077983b5b3cf4c244d38af61a7bd5))
* implement Material Icons support with style filtering and performance optimizations ([0c58d7e](https://github.com/LindemannRock/craft-icon-manager/commit/0c58d7e1d1acf2fe9b45c68321e01c3b4c1c3b5c))
* Implement robust SVG optimization with php-svg-optimizer library ([0d78f60](https://github.com/LindemannRock/craft-icon-manager/commit/0d78f60c136a04bfa56961dd9053f64069435143))
* implement virtual scrolling for icon picker grid ([ed08ef7](https://github.com/LindemannRock/craft-icon-manager/commit/ed08ef727b88633005e75188e10843c103e101ca))
* Improve SVGO optimization with smart issue detection and presets ([64a7f24](https://github.com/LindemannRock/craft-icon-manager/commit/64a7f24f436ab62bff754cf2cc8bc18da74b5a37))


### Bug Fixes

* logging configuration to use correct log levels ([fa554a7](https://github.com/LindemannRock/craft-icon-manager/commit/fa554a7bbc832d51749042e12ef5487ab7a91f05))
* replace inline icon embedding with single batch AJAX request ([58f7256](https://github.com/LindemannRock/craft-icon-manager/commit/58f72562574b8ac8eeb6010feee3db51df61603d))

## [1.9.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.8.0...v1.9.0) - 2025-10-02


### Features

* add refresh all icons button to utilities page ([1d22674](https://github.com/LindemannRock/craft-icon-manager/commit/1d226743f25168b44ebc618ba8a5198ed0be57aa))

## [1.8.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.7.1...v1.8.0) - 2025-10-01


### Features

* Convert Icon Manager to custom file-based cache storage ([f071d03](https://github.com/LindemannRock/craft-icon-manager/commit/f071d03956b37a62b43108d99192e8b2b6ae8e80))
* Redesign Icon Manager utilities page and improve cache UX ([ab4811d](https://github.com/LindemannRock/craft-icon-manager/commit/ab4811d918ae8fcff5f5f5bda8e4eeda54488756))


### Bug Fixes

* update PHP requirement from ^8.0.2 to ^8.2 in composer.json ([327b028](https://github.com/LindemannRock/craft-icon-manager/commit/327b028abfeb0780c9c51a08f70f469a92ba9e8d))

## [1.7.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.7.0...v1.7.1) - 2025-09-25


### Miscellaneous Chores

* **docs:** correct formatting and update log level settings in README ([eceae47](https://github.com/LindemannRock/craft-icon-manager/commit/eceae471237b9880148352fa3fce4ebbdae083ee))

## [1.7.0](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.6...v1.7.0) - 2025-09-25


### Features

* add Clear Icon Cache utility template and update rendering path ([6abf77f](https://github.com/LindemannRock/craft-icon-manager/commit/6abf77fb6db30bd6c3af593f39ba280a01f3e89a))


### Bug Fixes

* disable log viewer on Servd edge servers ([b8ac3c7](https://github.com/LindemannRock/craft-icon-manager/commit/b8ac3c79b68e0683360b3c163026940c359391d9))

## [1.6.6](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.5...v1.6.6) - 2025-09-24


### Bug Fixes

* disable log viewer on Servd edge servers ([3e6a9a0](https://github.com/LindemannRock/craft-icon-manager/commit/3e6a9a06cb959b3fa8cb065734b62eead9779d5c))

## [1.6.5](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.4...v1.6.5) - 2025-09-24


### Bug Fixes

* enable log viewer for all environments ([2e98842](https://github.com/LindemannRock/craft-icon-manager/commit/2e9884263cc6cebf90ebde0709742526779cf9f6))

## [1.6.4](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.3...v1.6.4) - 2025-09-24


### Bug Fixes

* update log viewer disable condition for Servd environment ([718c391](https://github.com/LindemannRock/craft-icon-manager/commit/718c39131d698d7531c447f3ddc1cbd8a21ec1ba))

## [1.6.3](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.2...v1.6.3) - 2025-09-24


### Bug Fixes

* disable log viewer on Servd environment ([fd3b66d](https://github.com/LindemannRock/craft-icon-manager/commit/fd3b66dd7ab8b66fc9b34c8553e386eaa0c28b96))

## [1.6.2](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.1...v1.6.2) - 2025-09-24


### Bug Fixes

* prevent duplicate log warnings for console requests in Settings model ([2d7613a](https://github.com/LindemannRock/craft-icon-manager/commit/2d7613ae2a990db9c4130f502c9c3d8d0d50c2be))

## [1.6.1](https://github.com/LindemannRock/craft-icon-manager/compare/v1.6.0...v1.6.1) - 2025-09-24


### Bug Fixes

* update repository name and links in README and composer.json ([c9f1a8c](https://github.com/LindemannRock/craft-icon-manager/commit/c9f1a8c6164212768e0831f52037a9fcd13941f6))

## [1.6.0](https://github.com/LindemannRock/icon-manager/compare/v1.5.0...v1.6.0) - 2025-09-24


### Features

* integrate logging library and enhance settings validation ([ddeea93](https://github.com/LindemannRock/icon-manager/commit/ddeea93f879d31154c4bbc88f915fc22168f10ef))

## [1.5.0](https://github.com/LindemannRock/icon-manager/compare/v1.4.1...v1.5.0) - 2025-09-22


### Features

* Add comprehensive logging system with web interface ([76ca4da](https://github.com/LindemannRock/icon-manager/commit/76ca4dae9b084088e115355dd244be0d57391162))
* Add translation strings for icon manager plugin ([e3b36a7](https://github.com/LindemannRock/icon-manager/commit/e3b36a7217951713ee3e1cea271b4eaaf7e7ccde))
* implement comprehensive logging system for Icon Manager ([06e6b9d](https://github.com/LindemannRock/icon-manager/commit/06e6b9d3e4c1dbe41db82ced56b1b956d4b64a11))


### Bug Fixes

* update .gitignore to properly exclude logs and add backup files ([69bae12](https://github.com/LindemannRock/icon-manager/commit/69bae12f1fcfc75c5ea2235ed532f4000832d79e))

## [1.4.1](https://github.com/LindemannRock/icon-manager/compare/v1.4.0...v1.4.1) - 2025-09-15


### Bug Fixes

* update copyright notice and format in LICENSE file ([6e97c76](https://github.com/LindemannRock/icon-manager/commit/6e97c766f8528b67b98a7693bfd8637dc1301d71))

## [1.4.0](https://github.com/LindemannRock/icon-manager/compare/v1.3.0...v1.4.0) - 2025-09-14


### Features

* add plugin credit component to icon sets and settings pages ([3f6b68a](https://github.com/LindemannRock/icon-manager/commit/3f6b68a92f87a3b2bca93a315eae5f881c28126f))

## [1.3.0](https://github.com/LindemannRock/icon-manager/compare/v1.2.0...v1.3.0) - 2025-09-12


### Features

* add eager loading support and fix custom label site isolation ([88a5207](https://github.com/LindemannRock/icon-manager/commit/88a520777fec519d1db17b205275b5b4f2c56e51))

## [1.2.0](https://github.com/LindemannRock/icon-manager/compare/v1.1.4...v1.2.0) - 2025-09-12


### Features

* add eager loading support to IconManagerField ([5e793e6](https://github.com/LindemannRock/icon-manager/commit/5e793e6501270727641812191d48d89020bb2463))

## [1.1.4](https://github.com/LindemannRock/icon-manager/compare/v1.1.3...v1.1.4) - 2025-09-10


### Bug Fixes

* update requirements for Craft CMS and PHP versions in README ([62a0be2](https://github.com/LindemannRock/icon-manager/commit/62a0be27102a85712fa97b50fb1f74d75a0e5d16))

## [1.1.3](https://github.com/LindemannRock/icon-manager/compare/v1.1.2...v1.1.3) - 2025-09-10


### Bug Fixes

* update display name and icon method in ClearIconCache utility ([583dbf0](https://github.com/LindemannRock/icon-manager/commit/583dbf043c6b43b80a67f88c33ec498c62f0ad4c))

## [1.1.2](https://github.com/LindemannRock/icon-manager/compare/v1.1.1...v1.1.2) - 2025-09-01


### Bug Fixes

* include essential Control Panel JavaScript assets ([0616bba](https://github.com/LindemannRock/icon-manager/commit/0616bbab30a9ee406552e4b166b249131c2efca0))

## [1.1.1](https://github.com/LindemannRock/icon-manager/compare/v1.1.0...v1.1.1) - 2025-09-01


### Bug Fixes

* update license to MIT in composer.json and LICENSE.md ([56e5c45](https://github.com/LindemannRock/icon-manager/commit/56e5c4512f4ba30a0f551bcf8985cf85e7df6870))

## [1.1.0](https://github.com/LindemannRock/icon-manager/compare/v1.0.1...v1.1.0) - 2025-09-01


### Features

* add comprehensive configuration and metadata documentation ([248c3cb](https://github.com/LindemannRock/icon-manager/commit/248c3cb46c0e6f38ad0b8cf6daa5ac533c7d41ae))

## [1.0.1](https://github.com/LindemannRock/icon-manager/compare/v1.0.0...v1.0.1) - 2025-09-01


### Bug Fixes

* update documentation and changelog URLs to use 'main' branch ([bff8aec](https://github.com/LindemannRock/icon-manager/commit/bff8aecd5a4998c25f05d393f71406485a36430a))

## 1.0.0 - 2025-09-01


### Features

* initial Icon Manager plugin implementation ([14195c3](https://github.com/LindemannRock/icon-manager/commit/14195c3ceb9f06f37b2811e1bdb63f41f7f6a2f4))
