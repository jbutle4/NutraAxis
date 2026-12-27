(function () {
  var modeButtons = document.querySelectorAll("[data-mode]");
  var scanPanel = document.querySelector("[data-scan-panel]");
  var scanRaw = document.getElementById("scan-raw");
  var scanMsg = document.querySelector("[data-scan-msg]");

  function setMode(mode) {
    modeButtons.forEach(function (button) {
      button.setAttribute("aria-pressed", button.getAttribute("data-mode") === mode ? "true" : "false");
    });
    if (scanPanel) {
      scanPanel.hidden = mode === "manual";
    }
  }

  modeButtons.forEach(function (button) {
    button.addEventListener("click", function () {
      setMode(button.getAttribute("data-mode"));
    });
  });
  if (modeButtons.length) {
    setMode("manual");
  }

  var sampleBadge = document.querySelector("[data-sample-badge]");
  if (sampleBadge && scanRaw) {
    sampleBadge.addEventListener("click", function () {
      scanRaw.value = "LM://SYN-1001|Synthetic Expo 2026|Riley|Patel|Lakeside Clinic";
    });
  }

  var sampleCard = document.querySelector("[data-sample-card]");
  if (sampleCard && scanRaw) {
    sampleCard.addEventListener("click", function () {
      scanRaw.value = "BEGIN:VCARD\nN:Morgan;Quinn\nORG:Cedar Family Practice\nEMAIL:quinn.morgan@example.test\nTEL:5550101777\nEND:VCARD";
    });
  }

  var applyScan = document.querySelector("[data-apply-scan]");
  if (applyScan && scanRaw) {
    applyScan.addEventListener("click", function () {
      var raw = scanRaw.value.trim();
      try {
        var parsed = parseScan(raw);
        setField("first", parsed.first);
        setField("last", parsed.last);
        setField("company", parsed.company);
        setField("email", parsed.email);
        setField("phone", parsed.phone);
        setField("event", parsed.event);
        setField("source", parsed.source);
        if (scanMsg) {
          scanMsg.textContent = "Review the extracted details before saving.";
        }
      } catch (error) {
        if (scanMsg) {
          scanMsg.textContent = error.message;
        }
      }
    });
  }

  function setField(id, value) {
    var field = document.getElementById(id);
    if (field && value) {
      field.value = value;
    }
  }

  function parseScan(raw) {
    if (/^https?:/i.test(raw)) {
      throw new Error("This is a web link. Scan the QR on a conference badge.");
    }
    var parts = raw.split("|").map(function (part) { return part.trim(); });
    if (parts.length >= 5 && parts[0].indexOf("LM://") === 0) {
      return {
        first: parts[2] || "",
        last: parts[3] || "",
        company: parts[4] || "",
        event: parts[1] || "",
        source: "Trade show"
      };
    }
    if (/BEGIN:VCARD/i.test(raw)) {
      var line = function (key) {
        var match = raw.match(new RegExp("^" + key + "[^:]*:(.*)$", "mi"));
        return match ? match[1].trim() : "";
      };
      var names = line("N").split(";");
      return {
        first: names[1] || "",
        last: names[0] || "",
        company: line("ORG"),
        email: line("EMAIL"),
        phone: line("TEL"),
        source: "Direct"
      };
    }
    throw new Error("Unsupported scan. Use an LM badge, vCard, or manual entry.");
  }
})();
