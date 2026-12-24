<?php $this->start_script() ?>
	<script>
		document.addEventListener("input", function(event) {
			if(!event.target.matches("input[data-format=username]")) {
				return;
			}

			let username = event.target.value;

			username = username.replace(/[^\w.\s]/g, "");
			//a run of spaces, also next to a dot already converted while typing, becomes a single dot
			username = username.replace(/[\s.]*\s[\s.]*/g, ".");

			event.target.value = username;
		});
	</script>
<?php $this->stop_script() ?>
