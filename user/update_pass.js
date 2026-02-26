 const newPass = document.getElementById("new_pass");
        const conPass = document.getElementById("con_pass");
        const passError = document.getElementById("passError");
        const matchError = document.getElementById("matchError");

        function validate() {
            let isValid = true;

            if (newPass.value.length < 8) {
                passError.textContent = "Password must be at least 8 characters.";
                isValid = false;
            } else {
                passError.textContent = "";
            }

            if (conPass.value !== newPass.value) {
                matchError.textContent = "Passwords do not match.";
                isValid = false;
            } else {
                matchError.textContent = "";
            }

            return isValid;
        }

        newPass.addEventListener("input", validate);
        conPass.addEventListener("input", validate);

        document.getElementById("passwordForm").addEventListener("submit", function(e) {
            if (!validate()) {
                e.preventDefault();
            }
        });