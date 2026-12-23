/**
 * Media selector script
 *
 * @package    mod_ubicast
 * @copyright  2013 UbiCast {@link https://www.ubicast.eu}
 * @license    https://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

window.MediaSelector = function(options) {
    if (!options) {
        options = {};
    }
    if (!options.moodleURL) {
        throw new Error('The "moodleURL" argument is mandatory.');
    }
    if (!options.nudgisURL) {
        throw new Error('The "nudgisURL" argument is mandatory.');
    }
    if (!options.target) {
        throw new Error('The "target" argument is mandatory.');
    }
    this.moodleURL = options.moodleURL;
    // The moodleURL param must be something like '/mod/ubicast/lti.php?id=1'.
    this.nudgisURL = options.nudgisURL;
    if (this.nudgisURL[this.nudgisURL.length - 1] == '/') {
        this.nudgisURL = this.nudgisURL.slice(0, -1);
    }
    this.filterBySpeaker = options.filterBySpeaker ? true : false;
    // Name of the input holding the picked object ID. Defaults to 'mediaid' for backward compatibility.
    this.inputName = options.inputName || 'mediaid';
    this.target = CSS.escape(options.target);
    this.targetSafe = this.target.replace(/[^A-Za-z0-9_-]/g, '');

    if (document.readyState === 'loading') {
        // The loading hasn't finished yet.
        document.addEventListener('DOMContentLoaded', this.init.bind(this));
    } else {
        // The `DOMContentLoaded` event has already fired.
        this.init();
    }
};

/**
 * Extract the Nudgis resource ID from a value entered in a resource ID field.
 *
 * If the value contains a Nudgis object ID as a path segment (e.g. a permalink like
 * "https://nudgis.example.com/permalink/v124cbdfb0e5c9e28a30/"), only the ID is returned.
 * Other values (a bare ID or a keyword such as "sync") are returned trimmed.
 *
 * This is the client side counterpart of \mod_ubicast\local\resource_id::clean(): both must
 * stay consistent. It is also used by other UbiCast plugins (e.g. tiny_ubicast).
 *
 * @param {String} value The value entered by the user.
 * @returns {String} The resource ID.
 */
window.MediaSelector.extractResourceId = function(value) {
    value = value ? String(value).trim() : '';
    const match = /(?:^|\/)([cvlp][a-z0-9]{19})(?:[/?#]|$)/.exec(value);
    return match ? match[1] : value;
};

/**
 * Check whether a resource ID (as returned by extractResourceId()) is valid.
 *
 * A valid resource ID only contains alphanumerics, "-" and "_" (e.g. an object ID like
 * "v124cbdfb0e5c9e28a30" or a keyword such as "sync"), like the values accepted by
 * \mod_ubicast\local\resource_id::clean(). An empty value is not valid.
 *
 * @param {String} resourceId The resource ID.
 * @returns {Boolean} True if the resource ID is valid.
 */
window.MediaSelector.isValidResourceId = function(resourceId) {
    return /^[A-Za-z0-9_-]+$/.test(resourceId || '');
};

window.MediaSelector.prototype.init = function() {
    const input = document.querySelector('#' + this.target + ' input[name=' + this.inputName + ']');
    this.onPick(window.MediaSelector.extractResourceId(input.value), null, null);

    // Replace a pasted URL (e.g. a permalink) by the resource ID it contains.
    const cleanInput = () => {
        const resourceId = window.MediaSelector.extractResourceId(input.value);
        if (resourceId !== input.value) {
            input.value = resourceId;
        }
    };
    input.addEventListener('change', cleanInput);
    input.addEventListener('paste', () => {
        // The pasted text is only in the input value after the event.
        setTimeout(cleanInput, 0);
    });

    window.addEventListener('message', (event) => {
        if (event.origin !== this.nudgisURL) {
            return;
        }
        const data = event.data ? event.data : null;
        if (data.state && data.state == 'IDLE' || data.target !== this.targetSafe) {
            return;
        }
        if (!data.item || !data.item.oid) {
            throw new Error('No oid in message from Nudgis page.');
        }
        this.onPick(data.item.oid, data.item.thumb, data.item.title);
    }, false);
};

window.MediaSelector.prototype.onPick = function(oid, thumbURL, title) {
    const input = document.querySelector('#' + this.target + ' input[name=' + this.inputName + ']');
    input.value = oid;
    const inputThumb = document.querySelector('#' + this.target + ' input[name=mediaimg]');
    if (inputThumb) {
        inputThumb.value = thumbURL ? thumbURL : '/static/mediaserver/images/video.svg';
    }
    const inputTitle = document.querySelector('#' + this.target + ' input[name=mediatitle]');
    if (inputTitle) {
        inputTitle.value = title ? title : 'Nudgis content';
    }
    // An invalid value (e.g. one entered by the user and rejected by the form validation) is kept
    // in the input but not sent to Nudgis: it would make the "next" URL invalid for lti.php and
    // the iframe would be redirected to the Nudgis home page.
    const initial = window.MediaSelector.isValidResourceId(oid) ? oid : null;
    const nextUrl = '/manager/?popup' + (this.filterBySpeaker ? '' : '&all') +
        '&return=postMessageAPI:' + this.targetSafe + (initial ? '&initial=' + initial : '');
    const iframe = document.querySelector('#' + this.target + ' .ubicast-iframe');
    iframe.src = this.moodleURL + '&next=' + window.encodeURIComponent(nextUrl);
    iframe.style.height = (initial ? 560 : 350) + 'px';
};
