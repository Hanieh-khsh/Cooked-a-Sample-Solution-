// login page form validation

function initLoginValidation() {
  const form = document.getElementById("login-form");
  if (!form) return;

  const emailEl = document.getElementById("login-email");
  const passEl = document.getElementById("login-password");
  const submit = form.querySelector('button[type="submit"], input[type="submit"]');

  const emailRe = /^[a-zA-Z0-9.!#$%&'*+/=?^_`{|}~-]+@[a-zA-Z0-9-]+(?:\.[a-zA-Z0-9-]+)*$/;
  const isEmailValid = (v) => emailRe.test(v.trim());
  const isPasswordValid = (v) => v.length >= 6 && !/\s/.test(v);

  const ensureErrorEl = (input) => {
    let err = input.nextElementSibling;
    if (!err || !err.classList.contains("field-error")) {
      err = document.createElement("small");
      err.className = "field-error";
      err.setAttribute("aria-live", "polite");
      input.insertAdjacentElement("afterend", err);
    }
    return err;
  };

  const setValidity = (input, ok, message) => {
    const err = ensureErrorEl(input);
    if (ok) {
      input.setAttribute("data-invalid", "false");
      input.removeAttribute("aria-invalid");
      err.textContent = "";
    } else {
      input.setAttribute("data-invalid", "true");
      input.setAttribute("aria-invalid", "true");
      err.textContent = message;
    }
  };

  const validate = () => {
    const emailOk = isEmailValid(emailEl.value);
    const passOk = isPasswordValid(passEl.value);
    if (submit) submit.disabled = !(emailOk && passOk);
    return { emailOk, passOk };
  };

  if (submit) submit.disabled = true;

  emailEl.addEventListener("blur", () => {
    const { emailOk } = validate();
    setValidity(emailEl, emailOk, "Enter a valid email address (e.g. john@email.com).");
  });

  passEl.addEventListener("blur", () => {
    const { passOk } = validate();
    setValidity(passEl, passOk, "Password must be ≥ 6 characters and contain no spaces.");
  });

  emailEl.addEventListener("input", validate);
  passEl.addEventListener("input", validate);

  form.addEventListener("submit", (e) => {
    const { emailOk, passOk } = validate();
    if (!emailOk || !passOk) {
      e.preventDefault();
      if (!emailOk) emailEl.focus();
      else passEl.focus();
    }
  });
}

document.addEventListener("DOMContentLoaded", initLoginValidation);

// Create recipe form blank check

function initCreateRecipeValidation() {
  const form = document.querySelector("form[action='recipe-list.php']");
  if (!form) return;

  const input = form.querySelector("input[name='name']");
  const submit = form.querySelector("button[type='submit']");

  submit.disabled = true;

  input.addEventListener("input", () => {
    const value = input.value.trim();
    submit.disabled = value.length === 0;
  });

  form.addEventListener("submit", (e) => {
    if (!input.value.trim()) {
      e.preventDefault();
      submit.disabled = true;
      input.focus();
    }
  });
}

document.addEventListener("DOMContentLoaded", initCreateRecipeValidation);

// create recipe page character counter

document.addEventListener("DOMContentLoaded", () => {
  const fields = document.querySelectorAll("[data-maxlength]");

  fields.forEach((field) => {
    const max = parseInt(field.getAttribute("data-maxlength"), 10) || 0;
    if (max > 0) field.setAttribute("maxlength", String(max));

    const counterId = field.getAttribute("aria-describedby");
    const counter = counterId ? document.getElementById(counterId) : null;

    const form = field.closest("form");
    const submitBtn = form ? form.querySelector('button[type="submit"], input[type="submit"]') : null;

    const update = () => {
      const value = field.value;
      const len = value.length;
      const remaining = Math.max(0, max - len);
      const isBlank = !value.trim();

      if (counter) {
        counter.textContent = `${len}/${max}`;
        counter.classList.toggle("limit-reached", len >= max);
      }

      let limitMsg = form.querySelector(".limit-message");
      if (!limitMsg) {
        limitMsg = document.createElement("small");
        limitMsg.className = "limit-message";
        limitMsg.textContent = "Max character limit reached";
        counter.insertAdjacentElement("afterend", limitMsg);
      }
      limitMsg.classList.toggle("active", len >= max);

      const isValid = !isBlank && len <= max;
      field.toggleAttribute("data-invalid", !isValid);
      if (submitBtn) submitBtn.disabled = !isValid;
    };

    update();
    field.addEventListener("input", update);
  });
});

// for posting form-encoded data

function ajaxPostJson(url, data, callback) {
  const xhr = new XMLHttpRequest();
  xhr.open("POST", url, true);
  xhr.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");

  xhr.onreadystatechange = function () {
    if (xhr.readyState === 4) {
      if (xhr.status >= 200 && xhr.status < 300) {
        try {
          const json = JSON.parse(xhr.responseText);
          callback(null, json);
        } catch (e) {
          callback(e, null);
        }
      } else {
        callback(new Error("HTTP " + xhr.status), null);
      }
    }
  };

  const body = Object.keys(data)
    .map((key) => encodeURIComponent(key) + "=" + encodeURIComponent(data[key]))
    .join("&");

  xhr.send(body);
}

// periodic check for new recipes

function initRecipeListPolling() {
  const body = document.body;
  if (!body.classList.contains("recipe-list-page")) return;

  const mySection = document.querySelector(".my-recipes");
  const sharedSection = document.querySelector(".shared-recipes");
  if (!mySection && !sharedSection) return;

  const currentUserId = body.dataset.currentUserId || "";

  function getLatestCreated() {
    const cards = document.querySelectorAll(".recipe-card[data-created-at]");
    let latest = "";
    cards.forEach((card) => {
      const created = card.getAttribute("data-created-at") || "";
      if (created && (latest === "" || created > latest)) {
        latest = created;
      }
    });
    return latest;
  }

  function buildRecipeCard(recipe) {
    const article = document.createElement("article");
    article.className = "recipe-card grid";
    article.setAttribute("data-recipe-id", String(recipe.recipe_id));
    article.setAttribute("data-created-at", recipe.created_at);

    const header = document.createElement("header");
    header.className = "grid";

    const titleEl = document.createElement("h3");
    titleEl.className = "recipe-title";
    titleEl.textContent = recipe.title;

    const meta = document.createElement("div");
    meta.className = "meta grid meta-rows";

    const createdSpan = document.createElement("span");
    createdSpan.textContent = "Created: " + recipe.created_at;
    meta.appendChild(createdSpan);

    if (recipe.last_note_at) {
      const lastSpan = document.createElement("span");
      lastSpan.textContent = "Last note: " + recipe.last_note_at;
      meta.appendChild(lastSpan);
    }

    const countSpan = document.createElement("span");
    countSpan.textContent = "Notes: " + recipe.note_count;
    meta.appendChild(countSpan);

    header.appendChild(titleEl);
    header.appendChild(meta);
    article.appendChild(header);

    const actions = document.createElement("div");
    actions.className = "actions grid";

    const viewLink = document.createElement("a");
    viewLink.className = "btn secondary";
    viewLink.href = "view-recipe.php?id=" + encodeURIComponent(recipe.recipe_id);
    viewLink.textContent = "View recipe";
    actions.appendChild(viewLink);

    if (String(recipe.owner_id) === String(currentUserId)) {
      const manageLink = document.createElement("a");
      manageLink.className = "btn muted";
      manageLink.href = "manage-access.php?id=" + encodeURIComponent(recipe.recipe_id);
      manageLink.textContent = "Manage access";
      actions.appendChild(manageLink);
    }

    article.appendChild(actions);
    return article;
  }

  function insertRecipes(recipes) {
    recipes.forEach((recipe) => {
      if (document.querySelector('.recipe-card[data-recipe-id="' + recipe.recipe_id + '"]')) {
        return;
      }

      const targetSection =
        String(recipe.owner_id) === String(currentUserId) ? mySection : sharedSection;
      if (!targetSection) return;

      const emptyMsg = targetSection.querySelector("[data-empty-message]");
      if (emptyMsg) {
        emptyMsg.parentNode.removeChild(emptyMsg);
      }

      const card = buildRecipeCard(recipe);
      const firstCard = targetSection.querySelector(".recipe-card");
      if (firstCard) {
        targetSection.insertBefore(card, firstCard);
      } else {
        targetSection.appendChild(card);
      }
    });
  }

  function checkForNewRecipes() {
    const since = getLatestCreated();
    if (!since) {
    }

    ajaxPostJson("ajax-recipes.php", { since: since || "" }, function (err, data) {
      if (err || !Array.isArray(data) || data.length === 0) {
        return;
      }
      insertRecipes(data);
    });
  }

  // every 90 seconds
  checkForNewRecipes();
  window.setInterval(checkForNewRecipes, 90 * 1000);
}

document.addEventListener("DOMContentLoaded", initRecipeListPolling);

// save cooking note via AJAX

function initNoteFormAjax() {
  const body = document.body;
  if (!body.classList.contains("view-recipe-page")) return;

  const form = document.getElementById("add-note-form");
  if (!form) return;

  const textarea = form.querySelector("textarea[name='note']");
  if (!textarea) return;

  const recipeId = body.dataset.recipeId || "";
  let notesLoadedAt = body.dataset.notesLoadedAt || "";

  function createNotesListIfNeeded() {
    let list = document.querySelector(".notes-list");
    if (!list) {
      const notesPanel = document.querySelector(".notes-panel") || form.parentElement;
      const emptyMsg = notesPanel.querySelector("[data-empty-notes]");
      if (emptyMsg) {
        emptyMsg.parentNode.removeChild(emptyMsg);
      }
      list = document.createElement("ul");
      list.className = "notes-list";
      notesPanel.insertBefore(list, form);
    }
    return list;
  }

  function escapeHtml(str) {
    return String(str)
      .replace(/&/g, "&amp;")
      .replace(/</g, "&lt;")
      .replace(/>/g, "&gt;")
      .replace(/"/g, "&quot;")
      .replace(/'/g, "&#39;");
  }

  function addNoteToDom(note) {
    const list = createNotesListIfNeeded();

    const li = document.createElement("li");
    li.className = "note-item";

    const header = document.createElement("div");
    header.className = "note-header grid";

    const userDiv = document.createElement("div");
    userDiv.className = "note-user grid";

    if (note.avatar_url) {
      const img = document.createElement("img");
      img.src = note.avatar_url;
      img.alt = "";
      img.className = "avatar avatar-sm";
      userDiv.appendChild(img);
    } else {
      const avatar = document.createElement("div");
      avatar.className = "avatar avatar-sm";
      avatar.setAttribute("aria-hidden", "true");
      userDiv.appendChild(avatar);
    }

    const nameStrong = document.createElement("strong");
    nameStrong.textContent = note.screen_name;
    userDiv.appendChild(nameStrong);

    const timeEl = document.createElement("time");
    timeEl.className = "note-time";
    timeEl.textContent = note.created_at;

    header.appendChild(userDiv);
    header.appendChild(timeEl);

    const bodyP = document.createElement("p");
    bodyP.className = "note-body";
    // simple newline-><br> handling
    const parts = String(note.body).split("\n");
    parts.forEach((part, index) => {
      if (index > 0) bodyP.appendChild(document.createElement("br"));
      bodyP.appendChild(document.createTextNode(part));
    });

    li.appendChild(header);
    li.appendChild(bodyP);
    list.appendChild(li);
  }

  form.addEventListener("submit", function (e) {
    e.preventDefault();

    const text = textarea.value.trim();
    if (!text) {
      textarea.focus();
      return;
    }

    ajaxPostJson(
      "ajax-save-note.php",
      {
        recipe_id: recipeId,
        note: text,
        since: notesLoadedAt || "",
      },
      function (err, data) {
        if (err || !data || !Array.isArray(data.notes)) {
          // simple silent failure for now; could show message
          return;
        }

        data.notes.forEach(addNoteToDom);

        if (data.latest_created_at) {
          notesLoadedAt = data.latest_created_at;
          body.dataset.notesLoadedAt = notesLoadedAt;
        }

        form.reset();
        textarea.focus();
      }
    );
  });
}

document.addEventListener("DOMContentLoaded", initNoteFormAjax);