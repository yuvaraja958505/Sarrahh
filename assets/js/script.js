document.addEventListener('DOMContentLoaded', function() {
  // Password toggle functionality
  const togglePassword = document.querySelector('.toggle-password');
  const password = document.getElementById('password');
  
  if (togglePassword && password) {
    togglePassword.addEventListener('click', function() {
      const type = password.getAttribute('type') === 'password' ? 'text' : 'password';
      password.setAttribute('type', type);
      this.querySelector('i').classList.toggle('bi-eye-fill');
      this.querySelector('i').classList.toggle('bi-eye-slash-fill');
    });
  }

  // Form validation
  const forms = document.querySelectorAll('.needs-validation');
  Array.prototype.slice.call(forms).forEach(function(form) {
    form.addEventListener('submit', function(event) {
      if (!form.checkValidity()) {
        event.preventDefault();
        event.stopPropagation();
      } else {
        // Show loading spinner on valid form submission
        const submitBtn = form.querySelector('button[type="submit"]');
        const spinner = submitBtn.querySelector('.spinner-border');
        submitBtn.disabled = true;
        spinner.classList.remove('d-none');
      }
      form.classList.add('was-validated');
    }, false);
  });
});