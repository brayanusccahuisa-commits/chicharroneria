import './bootstrap';

const orderForm = document.querySelector('[data-order-form]');

if (orderForm) {
	const quantityInputs = orderForm.querySelectorAll('[data-order-quantity]');
	const orderTotal = orderForm.querySelector('[data-order-total]');
	const currencyFormat = new Intl.NumberFormat('es', {
		minimumFractionDigits: 2,
		maximumFractionDigits: 2,
	});

	const updateOrderTotal = () => {
		const total = [...quantityInputs].reduce((sum, input) => {
			const quantity = Number.parseInt(input.value, 10) || 0;
			const price = Number.parseFloat(input.dataset.price) || 0;

			return sum + quantity * price;
		}, 0);

		orderTotal.textContent = currencyFormat.format(total);
	};

	quantityInputs.forEach((input) => input.addEventListener('input', updateOrderTotal));
	updateOrderTotal();
}
