<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLoansTable extends Migration
{
    public function up()
    {
        Schema::create('loans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->onDelete('cascade');
            $table->decimal('amount', 10, 2);
            $table->integer('tenure_months');
            $table->decimal('interest_rate', 5, 2)->default(12);
            $table->decimal('emi_amount', 10, 2);
            $table->decimal('total_payable', 10, 2);
            $table->decimal('total_paid', 10, 2)->default(0);
            $table->enum('status', ['pending', 'under_review', 'approved', 'rejected', 'disbursed', 'completed', 'defaulted'])->default('pending');
            $table->integer('risk_score')->nullable();
            $table->string('rejection_reason')->nullable();
            $table->enum('employment_type', ['salaried', 'self_employed', 'student', 'unemployed']);
            $table->decimal('monthly_income', 10, 2);
            $table->enum('education', ['high_school', 'graduate', 'post_graduate', 'other']);
            $table->decimal('monthly_expenses', 10, 2)->default(0);
            $table->boolean('has_existing_loans')->default(false);
            $table->text('purpose')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down()
    {
        Schema::dropIfExists('loans');
    }
}
