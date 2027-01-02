/**
 * Searchable multiselect whose chips survive a search.
 *
 * With `searchOptions` on, ui-select replaces its option list on every search, and looks the
 * selected chips up in that list, so products picked earlier would disappear from view.
 */
define([
    'Magento_Ui/js/form/element/ui-select'
], function (Select) {
    'use strict';

    return Select.extend({
        /** @inheritdoc */
        initialize: function () {
            this.knownOptions = {};
            this._super();
            this.remember(this.cacheOptions.plain);

            return this;
        },

        /** @inheritdoc */
        toggleOptionSelected: function (data) {
            this.remember([data]);

            return this._super(data);
        },

        /** @inheritdoc */
        getSelected: function () {
            var known = this.knownOptions;

            return (this.value() || []).map(function (id) {
                return known[id];
            }).filter(Boolean);
        },

        /**
         * @param {Array} options
         */
        remember: function (options) {
            (options || []).forEach(function (option) {
                this.knownOptions[option.value] = option;
            }, this);
        }
    });
});
