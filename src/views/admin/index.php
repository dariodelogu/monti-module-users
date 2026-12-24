<?php
	\Document::get()->title = __("Users list");
	$this->parent(module_view("Admin::template"));
	$can_create = \Auth::user()->can("users.create");
?>

<?php $this->start_section("admin_content") ?>
	<?php if($can_create): ?>
	<div class="text-end">
		<a href="<?=url("users.admin.new")?>" class="btn btn-primary"><?=__("New user")?></a>
	</div>
	<?php endif; ?>
	<div class="mt-3">
		<?=view("HTMLelements/table", [
			"advanced" => true,
			"var_name" => "usersT",
			"columns" => [
				__("User"),
				__("Creation date"),
				__("Active"),
				__("Actions")
			],
			"options" => [
				"remoteURL" => url("users.admin.index_data")
			]
		])?>
	</div>
<?php $this->stop_section() ?>
<?php $this->start_script() ?>
	<script>
		sjs.documentReady(function() {
			usersT.onRender = function () {
				sjs(usersT.table.get().querySelector("tbody")).find(".btn-delete").clearListeners().bind("click", function(e) {
					e.preventDefault();
					var model = this.getAttribute("data-model");
					modal.confirm({
						confirm: function() {
							sjs.ajax({
								url: "<?=url("users.admin.delete", ["user_id" => "__REPLACE__"])?>".replace("__REPLACE__", model),
								type: "DELETE",
								success: function(r) {
									if(r == 1) {
										notify.success();
										usersT.render();
									}
									else {
										notify.error();
									}
								},
								error: function() {
									notify.error();
								}
							});
						}
					});
				});
			};
		});
	</script>
<?php $this->stop_script() ?>