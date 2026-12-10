function openModal(modalId){
    document.getElementById(modalId).style.display = "block";
}

function closeModal(modalId){
    document.getElementById(modalId).style.display = "none";
}

let isLoggedIn = false;
function loginUser(){

    isLoggedIn = true;
    let username =
     localStorage.getItem("username");

    document.getElementById("login-status").innerHTML =
     username|| "Guest";

    closeModal("loginModal");

    localStorage.setItem("isLoggedIn", "true");
}
function signupUser(){
     let name =
     document.getElementById("signup-name").value;
     localStorage.setItem("username", name);

     document.getElementById("signup-message").innerHTML =
    "✅ Account created successfully! Please log in.";

    setTimeout(() => {

        closeModal("signupModal");

        openModal("loginModal");

    }, 1500);
}
if(localStorage.getItem("isLoggedIn") === "true"){

    isLoggedIn = true;

    document.getElementById("login-status").innerHTML =
   localStorage.getItem("username");


}
window.onload = function(){

    let username = localStorage.getItem("username");
    let loggedIn = localStorage.getItem("isLoggedIn");

    if(username && loggedIn === "true"){

        document.getElementById("login-status").innerHTML =
        "👤 " + username;

        isLoggedIn = true;
    }
    else{

        document.getElementById("login-status").innerHTML =
        "Log-In";

        isLoggedIn = false;
    }


}
function sendInquiry(event){

    event.preventDefault();

    let name =
    document.getElementById("inq-name").value;

    let email =
    document.getElementById("inq-email").value;

    let subject =
    document.getElementById("inq-subject").value;

    let message =
    document.getElementById("inq-message").value;

    if(
        name === "" ||
        email === "" ||
        subject === "" ||
        message === ""
    ){
        document.getElementById("inquiry-result").innerHTML =
        "❌ Please complete all fields.";
        return;
    }

    document.getElementById("inquiry-result").innerHTML =
    "✅ Inquiry submitted successfully!";
}

