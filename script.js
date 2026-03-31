/**
 * PORTAL KARYAWAN INTERNAL - JAVASCRIPT UTILITIES
 */

// ============================================
// SIDEBAR TOGGLE
// ============================================

function toggleSidebar() {
  const sidebar = document.querySelector(".sidebar");
  const overlay = document.querySelector(".sidebar-overlay");
  const mainWrapper = document.querySelector(".main-wrapper");

  if (window.innerWidth <= 768) {
    // Mobile: toggle active class
    if (sidebar && overlay) {
      sidebar.classList.toggle("active");
      overlay.classList.toggle("active");
      document.body.style.overflow = sidebar.classList.contains("active")
        ? "hidden"
        : "";
    }
  } else {
    // Desktop: toggle collapsed class
    if (sidebar && mainWrapper) {
      sidebar.classList.toggle("collapsed");
      mainWrapper.classList.toggle("sidebar-collapsed");
    }
  }
}

// Close sidebar on escape key
document.addEventListener("keydown", (e) => {
  if (e.key === "Escape") {
    const sidebar = document.querySelector(".sidebar");
    const overlay = document.querySelector(".sidebar-overlay");

    if (sidebar && overlay && sidebar.classList.contains("active")) {
      sidebar.classList.remove("active");
      overlay.classList.remove("active");
      document.body.style.overflow = "";
    }
  }
});

/**
 * Format date to Indonesian locale
 * @param {string|Date} date
 * @returns {string}
 */
function formatDate(date) {
  const d = new Date(date);
  const options = {
    weekday: "long",
    year: "numeric",
    month: "long",
    day: "numeric",
  };
  return d.toLocaleDateString("id-ID", options);
}

/**
 * Format time to HH:MM
 * @param {string|Date} date
 * @returns {string}
 */
function formatTime(date) {
  const d = new Date(date);
  return d.toLocaleTimeString("id-ID", {
    hour: "2-digit",
    minute: "2-digit",
  });
}

/**
 * Format datetime relative (just now, 5 min ago, etc.)
 * @param {string|Date} date
 * @returns {string}
 */
function formatRelativeTime(date) {
  const now = new Date();
  const d = new Date(date);
  const diffMs = now - d;
  const diffMins = Math.floor(diffMs / 60000);
  const diffHours = Math.floor(diffMs / 3600000);
  const diffDays = Math.floor(diffMs / 86400000);

  if (diffMins < 1) {
    return "Baru saja";
  } else if (diffMins < 60) {
    return diffMins + " menit yang lalu";
  } else if (diffHours < 24) {
    return diffHours + " jam yang lalu";
  } else if (diffDays < 7) {
    return diffDays + " hari yang lalu";
  } else {
    return formatDate(date);
  }
}

/**
 * Get initials from name
 * @param {string} name
 * @returns {string}
 */
function getInitials(name) {
  const parts = name.trim().split(" ");
  if (parts.length === 1) {
    return parts[0].substring(0, 2).toUpperCase();
  }
  return (parts[0][0] + parts[parts.length - 1][0]).toUpperCase();
}

/**
 * Show toast notification
 * @param {string} message
 * @param {string} type (success, error, warning, info)
 */
function showToast(message, type = "info") {
  const toast = document.createElement("div");
  toast.className = `toast toast-${type}`;
  toast.textContent = message;
  toast.style.cssText = `
        position: fixed;
        top: 80px;
        right: 20px;
        padding: 16px 24px;
        background: ${type === "success" ? "#48bb78" : type === "error" ? "#f56565" : type === "warning" ? "#ed8936" : "#4299e1"};
        color: white;
        border-radius: 8px;
        box-shadow: 0 4px 6px rgba(0,0,0,0.1);
        z-index: 3000;
        animation: slideInRight 0.3s ease;
    `;

  document.body.appendChild(toast);

  setTimeout(() => {
    toast.style.animation = "slideOutRight 0.3s ease";
    setTimeout(() => toast.remove(), 300);
  }, 3000);
}

// Add animations
const style = document.createElement("style");
style.textContent = `
    @keyframes slideInRight {
        from { transform: translateX(100%); opacity: 0; }
        to { transform: translateX(0); opacity: 1; }
    }
    @keyframes slideOutRight {
        from { transform: translateX(0); opacity: 1; }
        to { transform: translateX(100%); opacity: 0; }
    }
`;
document.head.appendChild(style);

// ============================================
// MOBILE MENU TOGGLE
// ============================================

function initMobileMenu() {
  const toggle = document.querySelector(".mobile-menu-toggle");
  const menu = document.querySelector(".navbar-menu");

  if (toggle && menu) {
    toggle.addEventListener("click", () => {
      menu.classList.toggle("active");
    });

    // Close menu when clicking outside
    document.addEventListener("click", (e) => {
      if (!toggle.contains(e.target) && !menu.contains(e.target)) {
        menu.classList.remove("active");
      }
    });
  }
}

// ============================================
// SEARCH FUNCTIONALITY
// ============================================

function initSearch(filterSelector, itemSelector) {
  const searchInput = document.querySelector(".search-input");
  if (!searchInput) return;

  searchInput.addEventListener("input", (e) => {
    const query = e.target.value.toLowerCase();
    const items = document.querySelectorAll(itemSelector);

    items.forEach((item) => {
      const filterElement = item.querySelector(filterSelector);
      if (filterElement) {
        const text = filterElement.textContent.toLowerCase();
        if (text.includes(query)) {
          item.style.display = "";
        } else {
          item.style.display = "none";
        }
      }
    });
  });
}

// ============================================
// MODAL FUNCTIONALITY
// ============================================

function openModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.add("active");
    document.body.style.overflow = "hidden";
  }
}

function closeModal(modalId) {
  const modal = document.getElementById(modalId);
  if (modal) {
    modal.classList.remove("active");
    document.body.style.overflow = "";
  }
}

function initModals() {
  // Close modal on overlay click
  document.querySelectorAll(".modal-overlay").forEach((overlay) => {
    overlay.addEventListener("click", (e) => {
      if (e.target === overlay) {
        overlay.classList.remove("active");
        document.body.style.overflow = "";
      }
    });
  });

  // Close modal on close button click
  document.querySelectorAll(".modal-close").forEach((btn) => {
    btn.addEventListener("click", () => {
      const modal = btn.closest(".modal-overlay");
      if (modal) {
        modal.classList.remove("active");
        document.body.style.overflow = "";
      }
    });
  });

  // Close modal on escape key
  document.addEventListener("keydown", (e) => {
    if (e.key === "Escape") {
      document.querySelectorAll(".modal-overlay.active").forEach((modal) => {
        modal.classList.remove("active");
        document.body.style.overflow = "";
      });
    }
  });
}

// ============================================
// CHAT AUTO-REFRESH
// ============================================

let chatRefreshInterval = null;

function initChatRefresh(url, interval = 5000) {
  if (chatRefreshInterval) {
    clearInterval(chatRefreshInterval);
  }

  // Initial load
  loadChatMessages();

  // Auto refresh
  chatRefreshInterval = setInterval(loadChatMessages, interval);
}

function loadChatMessages() {
  const chatMessagesEl = document.querySelector(".chat-messages");
  const toUserId =
    document.querySelector("[data-to-user-id]")?.dataset?.toUserId;

  if (!chatMessagesEl || !toUserId) return;

  fetch(`chat_detail.php?to_user_id=${toUserId}&ajax=1`)
    .then((response) => response.text())
    .then((html) => {
      // Preserve scroll position if user is scrolled up
      const wasScrolledToBottom =
        chatMessagesEl.scrollHeight -
          chatMessagesEl.scrollTop -
          chatMessagesEl.clientHeight <
        50;

      chatMessagesEl.innerHTML = html;

      if (wasScrolledToBottom) {
        chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
      }
    })
    .catch((error) => console.error("Error loading messages:", error));
}

function scrollToBottomChat() {
  const chatMessagesEl = document.querySelector(".chat-messages");
  if (chatMessagesEl) {
    chatMessagesEl.scrollTop = chatMessagesEl.scrollHeight;
  }
}

// ============================================
// FORM VALIDATION
// ============================================

function validateForm(formId) {
  const form = document.getElementById(formId);
  if (!form) return false;

  let isValid = true;
  const requiredFields = form.querySelectorAll("[required]");

  requiredFields.forEach((field) => {
    if (!field.value.trim()) {
      isValid = false;
      field.classList.add("error");

      // Add error styling
      field.style.borderColor = "#f56565";
    } else {
      field.classList.remove("error");
      field.style.borderColor = "";
    }
  });

  return isValid;
}

// ============================================
// CONFIRMATION DIALOG
// ============================================

function confirmAction(message, callback) {
  if (confirm(message)) {
    callback();
  }
}

function initConfirmDelete() {
  document.querySelectorAll(".btn-delete").forEach((btn) => {
    btn.addEventListener("click", (e) => {
      e.preventDefault();
      const form = btn.closest("form");
      const message =
        btn.dataset.confirm || "Apakah Anda yakin ingin menghapus data ini?";

      if (confirm(message)) {
        form.submit();
      }
    });
  });
}

// ============================================
// UNREAD MESSAGE COUNTER
// ============================================

function initUnreadCounter(interval = 5000) {
  function updateUnreadCount() {
    fetch("api/unread_count.php")
      .then((response) => response.json())
      .then((data) => {
        const badge = document.querySelector(".unread-badge");
        if (badge) {
          if (data.count > 0) {
            badge.textContent = data.count;
            badge.style.display = "";
          } else {
            badge.style.display = "none";
          }
        }
      })
      .catch((error) => console.error("Error fetching unread count:", error));
  }

  // Initial load
  updateUnreadCount();

  // Auto refresh
  setInterval(updateUnreadCount, interval);
}

// ============================================
// AUTO-RESIZE TEXTAREA
// ============================================

function initAutoResizeTextarea() {
  document.querySelectorAll("textarea.auto-resize").forEach((textarea) => {
    textarea.addEventListener("input", function () {
      this.style.height = "auto";
      this.style.height = this.scrollHeight + "px";
    });
  });
}

// ============================================
// INITIALIZATION
// ============================================

document.addEventListener("DOMContentLoaded", () => {
  initMobileMenu();
  initModals();
  initConfirmDelete();
  initAutoResizeTextarea();

  // Initialize search if exists
  if (document.querySelector(".search-input")) {
    if (document.querySelector(".employee-card")) {
      initSearch(".employee-name", ".employee-card");
    }
  }

  // Initialize chat if on chat detail page
  if (document.querySelector(".chat-messages")) {
    scrollToBottomChat();
  }

  // Add smooth scroll
  document.querySelectorAll('a[href^="#"]').forEach((anchor) => {
    anchor.addEventListener("click", function (e) {
      e.preventDefault();
      const target = document.querySelector(this.getAttribute("href"));
      if (target) {
        target.scrollIntoView({ behavior: "smooth" });
      }
    });
  });
});

// ============================================
// SERVICE WORKER FOR PUSH NOTIFICATIONS (Optional)
// ============================================

if ("serviceWorker" in navigator) {
  // Register service worker for push notifications
  // Uncomment to enable
  // navigator.serviceWorker.register('/sw.js');
}
