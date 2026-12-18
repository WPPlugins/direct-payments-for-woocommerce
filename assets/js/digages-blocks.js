(function () {
    'use strict';
    if (!window.wc || !window.wc.wcBlocksRegistry || !window.wp || !window.wp.element) return;
    var config = window.digagesWoodpBlockMethods || {};
    var methods = Array.isArray(config.methods) ? config.methods : [];
    var createElement = window.wp.element.createElement;
    var decode = window.wp.htmlEntities ? window.wp.htmlEntities.decodeEntities : function (value) { return value; };
    methods.forEach(function (method) {
        var title = decode(method.title || 'Direct Payments');
        var description = method.description || '';
        var label = title;
        var icons=Array.isArray(method.icons)?method.icons:(method.icon?[method.icon]:[]);
        if (icons.length) {
            label = createElement('span', {className: 'digages-woodp-blocks-label'}, createElement('span', null, title), ...icons.map(function(url){return createElement('img', {key:url,src:url,alt:'',style:{maxHeight:'28px',maxWidth:'96px',marginLeft:'8px',verticalAlign:'middle'}});}));
        }
        var Content = function () { return createElement(window.wp.element.RawHTML, {className: 'digages-woodp-blocks-description'}, description); };
        window.wc.wcBlocksRegistry.registerPaymentMethod({
            name: method.id,
            label: label,
            ariaLabel: title,
            content: createElement(Content),
            edit: createElement(Content),
            canMakePayment: function () { return true; },
            supports: {features: ['products', 'subscriptions']},
            placeOrderButtonLabel: window.wp.i18n ? window.wp.i18n.__('Place order', 'direct-payments-for-woocommerce') : 'Place order'
        });
    });
}());
