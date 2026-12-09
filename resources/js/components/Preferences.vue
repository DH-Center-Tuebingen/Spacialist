<template>
    <!-- eslint-disable vue/no-unused-components -->
    <div class="h-100 row">
        <div class="col-2 h-100 border-end">
            <h6 class="fw-bold">
                {{ t('main.preference.domains.user') }}
            </h6>
            <nav class="nav nav-underline flex-column px-2">
                <router-link
                    v-for="(cat, k) in state.domains.user"
                    :key="`user-pref-subcat-${k}`"
                    :to="{ name: 'userpreferences', hash: `#${k}` }"
                    :class="setNavClasses(k, true)"
                >
                    <span v-if="cat.custom">
                        {{ t(cat.title) }}
                    </span>
                    <span v-else>
                        {{ t(`main.preference.domains.category.${k}`) }}
                    </span>
                </router-link>
            </nav>
            <hr>
            <h6 class="fw-bold">
                {{ t('main.preference.domains.system') }}
            </h6>
            <nav class="nav nav-underline flex-column px-2">
                <template
                    v-for="(cat, k) in state.domains.system"
                    :key="`sys-pref-subcat-${k}`"
                >
                    <router-link
                        v-if="!cat.hide || !cat.hide()"
                        :to="{ name: 'preferences', hash: `#${k}` }"
                        :class="setNavClasses(k)"
                    >
                        <span v-if="cat.custom">
                            {{ t(cat.title) }}
                        </span>
                        <span v-else>
                            {{ t(`main.preference.domains.category.${k}`) }}
                        </span>
                    </router-link>
                </template>
            </nav>
        </div>
        <div class="col-10 d-flex flex-column h-100 overflow-scroll">
            <h3 class="d-flex flex-row gap-2 align-items-center">
                {{ t('global.preference', 2) }}
                <span v-if="state.domain == 'system'">
                    - System
                </span>
                <span v-else>
                    - User
                </span>
                <button
                    type="button"
                    class="btn btn-outline-success btn-sm"
                    @click="savePreferences()"
                >
                    <i class="fas fa-fw fa-save" />
                    {{ t('global.save') }}
                </button>
            </h3>
            <div
                v-if="(!state.selectedCategory.hide || !state.selectedCategory.hide()) && state.selectedCategory?.preferences.length > 0"
                class="table-responsive flex-grow-1 overflow-x-hidden"
            >
                <table
                    v-dcan="'preferences_write'"
                    class="table table-light table-striped table-hover mb-0"
                >
                    <tbody>
                        <tr
                            v-for="preferencesBlock in state.selectedCategory.preferences"
                            :key="preferencesBlock.label"
                        >
                            <td>
                                <strong>
                                    {{ t(preferencesBlock.title) }}
                                </strong>
                            </td>
                            <td>
                                <component
                                    :is="preferencesBlock.component"
                                    :data="state.preferences[preferencesBlock.label]"
                                    @update:model-value="value => updateValue(preferencesBlock, value)"
                                    @changed="e => trackChanges(preferencesBlock.label, e)"
                                />
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
            <alert
                v-else
                :message="t('main.preference.domains.is_empty')"
                :type="'note'"
                :noicon="false"
                class="w-50"
            />
        </div>
    </div>
</template>

<script>
    import {
        computed,
        reactive,
        watch,
    } from 'vue';

    import { useI18n } from 'vue-i18n';
    import useSystemStore from '@/bootstrap/stores/system.js';
    import useUserStore from '@/bootstrap/stores/user.js';
    import { useToast } from '@/plugins/toast.js';

    import {
        useRoute,
    } from 'vue-router';

    import {
        can,
    } from '@/helpers/helpers.js';

    import GuiLanguage from '@/components/preferences/GuiLanguage.vue';
    import Color from '@/components/preferences/Color.vue';
    import ResetEmail from '@/components/preferences/ResetEmail.vue';
    import Columns from '@/components/preferences/Columns.vue';
    import ShowTooltips from '@/components/preferences/ShowTooltips.vue';
    import Tags from '@/components/preferences/Tags.vue';
    import ThesaurusLink from '@/components/preferences/ThesaurusLink.vue';
    import ProjectName from '@/components/preferences/ProjectName.vue';
    import OpenAccess from '@/components/preferences/OpenAccess.vue';
    import ProjectMaintainer from '@/components/preferences/ProjectMaintainer.vue';

    export default {
        components: {
            'gui-language-preference': GuiLanguage,
            'color-preference': Color,
            'reset-email-preference': ResetEmail,
            'columns-preference': Columns,
            'tooltips-preference': ShowTooltips,
            'tags-preference': Tags,
            'thesaurus-link-preference': ThesaurusLink,
            'project-name-preference': ProjectName,
            'open-access-preference': OpenAccess,
            'project-maintainer-preference': ProjectMaintainer,
        },
        setup(props, context) {
            const { t, locale } = useI18n();
            const systemStore = useSystemStore();
            const userStore = useUserStore();
            const toast = useToast();
            const currentRoute = useRoute();

            // FUNCTIONS
            const setDomains = route => {
                if(route.path.startsWith('/preferences/system')) {
                    state.domain = 'system';
                } else {
                    state.domain = 'user';
                }
                if(route.hash) {
                    state.category = route.hash.substring(1);
                }
            };

            const setNavClasses = (category, isUser = false) => {
                const classes = ['nav-link', 'text-reset', 'py-0', 'px-2'];
                if(isUser == (state.domain == 'user') && state.category == category) {
                    classes.push('active', 'text-muted');
                }
                return classes;
            };

            const trackChanges = (label, data) => {
                const c = state.domain;
                if(!state.dirtyData[c]) {
                    state.dirtyData[c] = {};
                }
                if(!state.dirtyData[c][label]) {
                    // The endpoint expect all values to be set.
                    // If any of those change they will be overwritten.
                    state.dirtyData[c][label] = {
                        label: label,
                        value: data,
                    };
                } else {
                    state.dirtyData[c][label].value = data;
                }
            };

            const updateValue = (preferencesBlock, data) => {
                if(preferencesBlock.data === 'v-model') {
                    state.preferences[preferencesBlock.label] = data;
                }
            };

            const savePreferences = async () => {
                if(!state.hasDirtyData) return;

                let updatedLanguage = null;
                if(state.dirtyData?.user?.['prefs.gui-language'] && state.dirtyData.user['prefs.gui-language'].value) {
                    updatedLanguage = state.dirtyData.user['prefs.gui-language'].value;
                }
                const changes = [];
                for(let k in state.dirtyData.user) {
                    const curr = state.dirtyData.user[k];
                    curr.user = true;
                    changes.push(curr);
                }
                for(let k in state.dirtyData.system) {
                    const curr = state.dirtyData.system[k];
                    changes.push(curr);
                }

                await systemStore.patchPreferences(changes);

                // Update language if value has changed
                if(!!updatedLanguage) {
                    locale.value = updatedLanguage;
                }
                state.dirtyData = {};

                const label = t('main.preference.toasts.updated.msg');
                toast.$toast(label, '', {
                    channel: 'success',
                    simple: true,
                });
            };

            const setPluginPreferences = () => {
                for(let domain in state.domains) {
                    for(let k in state.pluginPreferences[domain]) {
                        const category = state.pluginPreferences[domain][k];
                        if(!state.domains[domain][k]) {
                            state.domains[domain][k] = {
                                preferences: category.preferences.slice(),
                            };
                            if(category.custom) {
                                state.domains[domain][k].custom = true;
                                state.domains[domain][k].title = category.title;
                            }
                        } else {
                            state.domains[domain][k].preferences = domains[domain][k].preferences.concat(category.preferences.slice());
                        }
                    }
                }
            };

            // DATA
            const state = reactive({
                domain: 'system',
                category: 'general',
                dirtyData: {},
                hasDirtyData: computed(_ => Object.keys(state.dirtyData).length > 0),
                systemPreferences: computed(_ => systemStore.systemPreferences),
                userPreferences: computed(_ => userStore.preferences),
                preferences: computed(_ => {
                    if(state.domain == 'system') {
                        return state.systemPreferences;
                    } else {
                        return state.userPreferences;
                    }
                }),
                pluginPreferences: computed(_ => systemStore.registeredPluginPreferences),
                domains: computed(_ => systemStore.preferenceConfig),
                selectedCategory: computed(_ => state.domains[state.domain][state.category]),
            });
            const preferencesConfig = {
                user: {
                    general: {
                        preferences: [],
                    },
                    layout: {
                        preferences: [
                            {
                                title: 'main.preference.key.language',
                                label: 'prefs.gui-language',
                                component: 'gui-language-preference',
                                data: 'v-model'
                            },
                            {
                                title: 'main.preference.key.color.title',
                                label: 'prefs.color',
                                component: 'color-preference',
                            },
                        ],
                    },
                    interface: {
                        preferences: [
                            {
                                title: 'main.preference.key.columns.title',
                                label: 'prefs.columns',
                                component: 'columns-preference',
                            },
                            {
                                title: 'main.preference.key.tooltips',
                                label: 'prefs.show-tooltips',
                                component: 'tooltips-preference',
                            },
                        ],
                    },
                },
                system: {
                    general: {
                        preferences: [
                            {
                                title: 'main.preference.key.password_reset',
                                label: 'prefs.enable-password-reset-link',
                                component: 'reset-email-preference',
                            },
                            {
                                title: 'main.preference.key.tag_root',
                                label: 'prefs.tag-root',
                                component: 'tags-preference',
                            },
                            {
                                title: 'main.preference.key.link_thesaurex',
                                label: 'prefs.link-to-thesaurex',
                                component: 'thesaurus-link-preference',
                            },
                            {
                                title: 'main.preference.key.project.name',
                                label: 'prefs.project-name',
                                component: 'project-name-preference',
                                data: 'v-model'
                            },
                            {
                                title: 'main.preference.key.project.public',
                                label: 'prefs.enable-open-access',
                                component: 'open-access-preference',
                            },
                        ],
                    },
                    layout: {
                        preferences: [
                            {
                                title: 'main.preference.key.language',
                                label: 'prefs.gui-language',
                                component: 'gui-language-preference',
                                data: 'v-model'
                            },
                            {
                                title: 'main.preference.key.color.title',
                                label: 'prefs.color',
                                component: 'color-preference',
                            },
                        ],
                    },
                    interface: {
                        preferences: [
                            {
                                title: 'main.preference.key.columns.title',
                                label: 'prefs.columns',
                                component: 'columns-preference',
                            },
                            {
                                title: 'main.preference.key.tooltips',
                                label: 'prefs.show-tooltips',
                                component: 'tooltips-preference',
                            },
                        ],
                    },
                    openaccess: {
                        hide: _ => !state?.systemPreferences['prefs.enable-open-access'],
                        preferences: [
                            {
                                title: 'main.preference.key.project.maintainer',
                                label: 'prefs.project-maintainer',
                                component: 'project-maintainer-preference',
                            },
                        ],
                    },
                },
            };

            setDomains(currentRoute);
            setPluginPreferences();

            watch(currentRoute, (newValue, oldValue) => {
                setDomains(newValue);
            });

            // RETURN
            return {
                t,
                // HELPERS
                can,
                // LOCAL
                setNavClasses,
                trackChanges,
                updateValue,
                savePreferences,
                // PROPS
                // STATE
                state,
            };
        },
    };
</script>
