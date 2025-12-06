// RemediCare JavaScript functionality

document.addEventListener('DOMContentLoaded', function () {
    // Initialize the application
    initApp();
});

function initApp() {
    // Set up medication reminders
    setupReminders();

    // Initialize any interactive elements
    initInteractiveElements();

    // Check for browser notifications support
    checkNotificationSupport();
}

function setupReminders() {
    // This would typically interact with a backend service
    console.log('Reminder system initialized');

    // Check for upcoming medications every minute
    setInterval(checkUpcomingMedications, 60000);
}

function checkUpcomingMedications() {
    // This would check for medications due in the next 15 minutes
    // and show browser notifications
    if (Notification.permission === 'granted') {
        // Simulate checking for upcoming meds
        // In a real app, this would make an API call
        console.log('Checking for upcoming medications...');
    }
}

function checkNotificationSupport() {
    if (!("Notification" in window)) {
        console.log("This browser does not support notifications");
    } else if (Notification.permission === "default") {
        // Request permission
        Notification.requestPermission().then(function (permission) {
            if (permission === "granted") {
                console.log("Notification permission granted");
            }
        });
    }
}

function initInteractiveElements() {
    // Add smooth scrolling to all links
    document.querySelectorAll('a[href^="#"]').forEach(anchor => {
        anchor.addEventListener('click', function (e) {
            e.preventDefault();
            document.querySelector(this.getAttribute('href')).scrollIntoView({
                behavior: 'smooth'
            });
        });
    });

    // Add confirmation for delete actions
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function (e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && submitBtn.textContent.includes('Delete')) {
                if (!confirm('Are you sure you want to delete this item?')) {
                    e.preventDefault();
                }
            }
        });
    });
}

// Utility function to show notification
function showMedicationReminder(medication) {
    if (Notification.permission === 'granted') {
        const notification = new Notification('RemediCare Reminder', {
            body: `Time to take your ${medication.name} (${medication.dosage})`,
            icon: '/icon.png',
            tag: 'medication-reminder'
        });

        notification.onclick = function () {
            window.focus();
            this.close();
        };
    }
}

// Form validation
function validateMedicationForm(form) {
    const name = form.querySelector('input[name="name"]').value;
    const dosage = form.querySelector('input[name="dosage"]').value;
    const time = form.querySelector('input[name="reminder_time"]').value;

    if (!name || !dosage || !time) {
        alert('Please fill in all required fields');
        return false;
    }

    return true;
}
// Add these functions to your existing script.js

function setupMedicationTracking() {
    // Add event listeners for medication actions
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function (e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn && (submitBtn.textContent.includes('Taken') || submitBtn.textContent.includes('Missed'))) {
                const medicationName = this.closest('.medication-item').querySelector('.medication-name').textContent;
                const action = submitBtn.textContent.includes('Taken') ? 'taken' : 'missed';

                // Show confirmation
                if (!confirm(`Mark ${medicationName} as ${action}?`)) {
                    e.preventDefault();
                } else {
                    // Update UI immediately
                    const medicationItem = this.closest('.medication-item');
                    if (action === 'taken') {
                        medicationItem.classList.add('taken');
                        medicationItem.querySelector('.medication-actions').innerHTML =
                            '<span class="status-badge taken"><i class="fas fa-check"></i> Taken</span>';
                    }
                }
            }
        });
    });
}

function setupAppointmentBooking() {
    // Validate appointment date and time
    const appointmentForm = document.querySelector('form[action*="appointments"]');
    if (appointmentForm) {
        appointmentForm.addEventListener('submit', function (e) {
            const dateInput = this.querySelector('input[name="appointment_date"]');
            const timeInput = this.querySelector('input[name="appointment_time"]');
            const selectedDateTime = new Date(dateInput.value + ' ' + timeInput.value);
            const now = new Date();

            if (selectedDateTime <= now) {
                e.preventDefault();
                alert('Please select a future date and time for your appointment.');
                return false;
            }
        });
    }
}

// Initialize new functionality
document.addEventListener('DOMContentLoaded', function () {
    initApp();
    setupMedicationTracking();
    setupAppointmentBooking();
});
// Add these functions to script.js

function checkOverdueMedications() {
    // Check for overdue medications every minute
    setInterval(() => {
        fetch('check_reminders.php')
            .then(response => response.json())
            .then(data => {
                if (data.overdue_count > 0) {
                    showBrowserNotification('Overdue Medications',
                        `You have ${data.overdue_count} medication(s) that are overdue.`);

                    // Update UI if on dashboard
                    if (window.location.pathname.includes('dashboard.php')) {
                        location.reload();
                    }
                }
            });
    }, 60000);
}

function showBrowserNotification(title, message) {
    if (Notification.permission === 'granted') {
        new Notification(title, {
            body: message,
            icon: '/favicon.ico'
        });
    }
}

// Initialize all functionality
document.addEventListener('DOMContentLoaded', function () {
    initApp();
    setupMedicationTracking();
    setupAppointmentBooking();
    checkOverdueMedications();

    // Initialize language-specific adjustments
    initializeLanguageSupport();
});

function initializeLanguageSupport() {
    const html = document.documentElement;
    if (html.getAttribute('dir') === 'rtl') {
        // RTL specific adjustments
        document.querySelectorAll('.form-group').forEach(group => {
            group.style.textAlign = 'right';
        });
    }
}