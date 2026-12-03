<template>
    <string-attribute
        v-if="data.datatype == 'string'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <stringfield-attribute
        v-else-if="data.datatype == 'stringf'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <richtext-attribute
        v-else-if="data.datatype == 'richtext'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <integer-attribute
        v-else-if="data.datatype == 'integer'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <float-attribute
        v-else-if="data.datatype == 'double'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <bool-attribute
        v-else-if="data.datatype == 'boolean'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <percentage-attribute
        v-else-if="data.datatype == 'percentage'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <serial-attribute
        v-else-if="data.datatype == 'serial'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
    />

    <list-attribute
        v-else-if="data.datatype == 'list'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :entries="state.value"
        @change="updateDirtyState"
    />

    <epoch-attribute
        v-else-if="data.datatype == 'epoch' || data.datatype == 'timeperiod'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :epochs="state.selection"
        :type="data.datatype"
        @change="updateDirtyState"
    />

    <dimension-attribute
        v-else-if="data.datatype == 'dimension'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <si-unit-attribute
        v-else-if="data.datatype == 'si-unit'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :metadata="data.metadata"
        @change="updateDirtyState"
    />

    <tabular-attribute
        v-else-if="data.datatype == 'table'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :attribute="data"
        :preview-columns="preview ? previewData[data.id] : null"
        @expanded="e => $emit('expanded', e)"
        @change="updateDirtyState"
    />

    <iconclass-attribute
        v-else-if="data.datatype == 'iconclass'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :attribute="data"
        @change="updateDirtyState"
    />

    <rism-attribute
        v-else-if="data.datatype == 'rism'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :attribute="data"
        @change="updateDirtyState"
    />

    <geography-attribute
        v-else-if="data.datatype == 'geography'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :attribute="data"
        @change="updateDirtyState"
    />

    <entity-attribute
        v-else-if="data.datatype == 'entity' || data.datatype == 'entity-mc'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :multiple="data.datatype == 'entity-mc'"
        :hide-link="hideLinks"
        :value="state.value"
        :search-in="data.restrictions"
        @change="updateDirtyState"
    />

    <date-attribute
        v-else-if="data.datatype == 'date'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <daterange-attribute
        v-else-if="data.datatype == 'daterange'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <singlechoice-attribute
        v-else-if="data.datatype == 'string-sc'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :selections="state.selection"
        :selection-from="data.root_attribute_id"
        :selection-from-value="reactTo"
        :as-buttons="data?.pivot?.metadata?.as_buttons"
        @update-selection="onSelectionUpdate"
        @change="updateDirtyState"
    />

    <multichoice-attribute
        v-else-if="data.datatype == 'string-mc'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        :selections="state.selection"
        @change="updateDirtyState"
    />

    <userlist-attribute
        v-else-if="data.datatype == 'userlist'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <url-attribute
        v-else-if="data.datatype == 'url'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <sql-attribute
        v-else-if="data.datatype == 'sql'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
    />

    <address-attribute
        v-else-if="data.datatype == 'address'"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :default-value="state.value"
        :endpoint="handleAddressSearch"
        @change="updateDirtyState"
    />

    <system-separator-attribute
        v-else-if="data.datatype == 'system-separator'"
        :name="`attr-${data.id}`"
        :title="getSeparatorTitle(data)"
    />

    <component
        :is="state.pluginAttributes[data.datatype].component"
        v-else-if="state.pluginAttributes[data.datatype]"
        :key="state.pluginAttributes[data.datatype].key"
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />

    <default-attribute
        v-else
        :ref="el => setRef(el)"
        :disabled="state.disabled"
        :name="`attr-${data.id}`"
        :value="state.value"
        @change="updateDirtyState"
    />
</template>

<script>
    import {
        computed,
        nextTick,
        reactive,
        ref,
        toRefs,
        watch,
    } from 'vue';

    import useAttributeStore from '@/bootstrap/stores/attribute.js';
    import useSystemStore from '@/bootstrap/stores/system.js';

    import {
        getEmptyAttributeValue,
        _cloneDeep,
    } from '@/helpers/helpers.js';

    import {
        searchAddress,
    } from '@/api.js';

    import StringAttr from '@/components/attribute/String.vue';
    import Stringfield from '@/components/attribute/Stringfield.vue';
    import Richtext from '@/components/attribute/Richtext.vue';
    import IntegerAttr from '@/components/attribute/Integer.vue';
    import FloatAttr from '@/components/attribute/Float.vue';
    import Bool from '@/components/attribute/Bool.vue';
    import Percentage from '@/components/attribute/Percentage.vue';
    import Serial from '@/components/attribute/Serial.vue';
    import List from '@/components/attribute/List.vue';
    import Epoch from '@/components/attribute/Epoch.vue';
    import Dimension from '@/components/attribute/Dimension.vue';
    import SiUnit from '@/components/attribute/SiUnit.vue';
    import Tabular from '@/components/attribute/Tabular.vue';
    import Iconclass from '@/components/attribute/Iconclass.vue';
    import RISM from '@/components/attribute/Rism.vue';
    import Geography from '@/components/attribute/Geography.vue';
    import Entity from '@/components/attribute/Entity.vue';
    import DateAttr from '@/components/attribute/Date.vue';
    import DaterangeAttr from '@/components/attribute/Daterange.vue';
    import SingleChoice from '@/components/attribute/SingleChoice.vue';
    import MultiChoice from '@/components/attribute/MultiChoice.vue';
    import UserList from '@/components/attribute/UserList.vue';
    import Url from '@/components/attribute/Url.vue';
    import SqlAttr from '@/components/attribute/Sql.vue';
    import SystemSeparator from '@/components/attribute/SystemSeparator.vue';
    import DefaultAttr from '@/components/attribute/Default.vue';
    import Address from '@dh-center-tuebingen/dhc-components/Form/Address';

    export default {
        components: {
            'string-attribute': StringAttr,
            'stringfield-attribute': Stringfield,
            'richtext-attribute': Richtext,
            'integer-attribute': IntegerAttr,
            'float-attribute': FloatAttr,
            'bool-attribute': Bool,
            'percentage-attribute': Percentage,
            'serial-attribute': Serial,
            'dimension-attribute': Dimension,
            'si-unit-attribute': SiUnit,
            'epoch-attribute': Epoch,
            'list-attribute': List,
            'tabular-attribute': Tabular,
            'iconclass-attribute': Iconclass,
            'rism-attribute': RISM,
            'geography-attribute': Geography,
            'entity-attribute': Entity,
            'date-attribute': DateAttr,
            'daterange-attribute': DaterangeAttr,
            'singlechoice-attribute': SingleChoice,
            'multichoice-attribute': MultiChoice,
            'userlist-attribute': UserList,
            'url-attribute': Url,
            'sql-attribute': SqlAttr,
            'system-separator-attribute': SystemSeparator,
            'default-attribute': DefaultAttr,
            'address-attribute': Address,
        },
        props: {
            data: {
                type: Object,
                required: true,
            },
            valueWrapper: {
                type: Object,
                required: false,
                default: _ => new Object(),
            },
            disabled: {
                type: Boolean,
                required: false,
                default: false,
            },
            reactTo: {
                type: Number,
                required: false,
                default: -1,
            },
            hideLinks: {
                type: Boolean,
                required: false,
                default: false,
            },
            preview: {
                type: Boolean,
                required: false,
                default: false,
            },
            previewData: {
                type: Object,
                required: false,
                default: _ => new Object(),
            },
        },
        emits: ['expanded', 'change', 'update-selection'],
        setup(props, context) {
            const attributeStore = useAttributeStore();
            const systemStore = useSystemStore();
            const {
                data,
                valueWrapper,
                disabled,
            } = toRefs(props);

            // FETCH

            const handleAddressSearch = async (searchQuery, structured) => {
                return await searchAddress(searchQuery);
            };

            const getValueOrDefault = _ => {
                if(valueWrapper?.value?.value == null) {
                    return getEmptyAttributeValue(data.value.datatype);
                }

                return valueWrapper.value.value;
            };

            const attrRef = ref({});
            const legacyMode = ref(true);
            const state = reactive({
                type: computed(_ => data.value.datatype),
                pluginAttributes: computed(_ => systemStore.registeredPluginAttributes),
                disabled: computed(_ => data.value.isDisabled || disabled.value),
                value: _cloneDeep(getValueOrDefault()),
                externalUpdate: false,
                // TODO check for selection need?
                selection: computed(_ => attributeStore.getAttributeSelection(data.value.id) || []),
            });

            const setRef = el => {
                attrRef.value = el;
                if(attrRef.value?.v) {
                    v.value = attrRef.value.v;
                } else if(attrRef.value?.data) {
                    v.value = {
                        value: attrRef.value.data,
                        isValid: attrRef.value?.isValid,
                        isDirty: attrRef.value?.isDirty,
                    };
                    legacyMode.value = false;
                }
            };

            const updateDirtyState = e => {
                // non-legacy format gets valid/dirty update from component
                if(!legacyMode.value) {
                    v.value.isValid = e.valid;
                    v.value.isDirty = e.dirty;
                }
                context.emit('change', {
                    ...e,
                    attribute_id: data.value.id,
                });
            };

            const onSelectionUpdate = conceptId => {
                context.emit('update-selection', {
                    elemId: data.value.id,
                    conceptId: conceptId,
                });
            };

            const getSeparatorTitle = _ => {
                if(state.type != 'system-separator') return;

                if(data.value.pivot && data.value.pivot.metadata) {
                    return data.value.pivot.metadata.title;
                } else {
                    return null;
                }
            };

            const undirtyField = _ => {
                state.externalUpdate = false;
                if(attrRef.value && attrRef.value.undirtyField) {
                    attrRef.value.undirtyField();
                }
            };

            const resetFieldState = _ => {
                state.externalUpdate = false;
                if(attrRef.value && attrRef.value.resetFieldState) {
                    attrRef.value.resetFieldState();
                }
            };

            const handleExternalChange = changeData => {
                state.externalUpdate = !!changeData;
                if(state.externalUpdate) {
                    // set "initial" value (aka state.value) to external value
                    state.value = _cloneDeep(getValueOrDefault());

                    // if not dirty: resetFieldState to external "initial" value
                    // attrRef.value.v.meta.dirty = legacy format
                    // attrRef.value.isDirty = proposed new format
                    if(!attrRef.value?.v?.meta?.dirty && !attrRef.value?.isDirty) {
                        nextTick(_ => {
                            resetFieldState();
                        });
                    }
                }
            };

            const v = ref({});

            watch(_ => valueWrapper.value, (newValue, oldValue) => {
                state.value = _cloneDeep(getValueOrDefault());
            });

            // RETURN
            return {
                // HELPERS
                // LOCAL
                setRef,
                updateDirtyState,
                onSelectionUpdate,
                getSeparatorTitle,
                getValueOrDefault,
                handleAddressSearch,
                //
                undirtyField,
                resetFieldState,
                handleExternalChange,
                v,
                // STATE
                state,
            };
        },
    };
</script>