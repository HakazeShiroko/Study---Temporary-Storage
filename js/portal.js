// Lab 2 progress enhancement: client-side validation feedback and a status message.
// Server-side validation is added in Lab 3; this file never sends data anywhere.

(function () {
  'use strict';

  var form = document.getElementById('registrationForm');
  var status = document.getElementById('formStatus');
  if (!form || !status) {
    return;
  }

  form.addEventListener('submit', function (event) {
    event.preventDefault();
    event.stopPropagation();
    form.classList.add('was-validated');

    var firstInvalid = form.querySelector(':invalid');
    if (firstInvalid) {
      status.replaceChildren();
      firstInvalid.focus();
      return;
    }

    // Build the confirmation with textContent so user input is never parsed as HTML.
    var name = form.elements.fullName.value.trim();
    var select = form.elements.eventId;
    var eventName = select.options[select.selectedIndex].text;

    var alert = document.createElement('div');
    alert.className = 'alert alert-success d-flex gap-2 align-items-start mb-0';
    alert.setAttribute('role', 'status');

    var icon = document.createElement('span');
    icon.className = 'badge text-bg-success align-self-start';
    icon.textContent = 'Saved';

    var text = document.createElement('span');
    text.textContent = 'Thanks, ' + name + '. Your interest in "' + eventName +
      '" is recorded locally. No data was sent to a server.';

    alert.append(icon, text);
    status.replaceChildren(alert);
    alert.scrollIntoView({ block: 'nearest' });
  });
}());
