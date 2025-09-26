document.addEventListener('DOMContentLoaded', function() {
    const letterForm = document.getElementById('letterForm');
    const dateDropdown = document.getElementById('dateDropdown');
    const friendDropdown = document.getElementById('friendDropdown');
    const dateOptions = document.getElementById('dateOptions');
    const friendOptions = document.getElementById('friendOptions');

    function toggleDropdown(dropdown, optionsList) {
        const allOptions = document.querySelectorAll('.dropdown-options');
        allOptions.forEach(list => {
            if (list !== optionsList) {
                list.classList.remove('active');
            }
        });
        optionsList.classList.toggle('active');
    }

    function handleOptionSelect(option, dropdownButton) {
        dropdownButton.textContent = option.textContent;
        dropdownButton.dataset.value = option.dataset.value;
        option.parentElement.classList.remove('active');
    }

    dateDropdown.addEventListener('click', (e) => {
        e.preventDefault();
        toggleDropdown(dateDropdown, dateOptions);
    });

    friendDropdown.addEventListener('click', (e) => {
        e.preventDefault();
        toggleDropdown(friendDropdown, friendOptions);
    });

    dateOptions.querySelectorAll('li').forEach(option => {
        option.addEventListener('click', () => handleOptionSelect(option, dateDropdown));
    });

    friendOptions.querySelectorAll('li').forEach(option => {
        option.addEventListener('click', () => handleOptionSelect(option, friendDropdown));
    });

    document.addEventListener('click', (e) => {
        if (!e.target.closest('.dropdown')) {
            dateOptions.classList.remove('active');
            friendOptions.classList.remove('active');
        }
    });

    letterForm.addEventListener('submit', function(e) {
        e.preventDefault();

        const formData = {
            title: document.getElementById('letterTitle').value,
            content: document.getElementById('letterContent').value,
            selectedDate: dateDropdown.dataset.value,
            selectedFriend: friendDropdown.dataset.value
        };

        console.log('Form submitted:', formData);
    });
});