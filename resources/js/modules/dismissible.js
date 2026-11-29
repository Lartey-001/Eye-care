/**
 * Lets the user dismiss a message. The element contains a [data-dismiss] button.
 */
export default function dismissible(element) {
    element.querySelectorAll('[data-dismiss]').forEach((button) => {
        button.hidden = false;
        button.addEventListener('click', () => element.remove());
    });
}
